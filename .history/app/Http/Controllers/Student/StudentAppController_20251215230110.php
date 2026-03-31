<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Merchant;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAppController extends Controller
{
    private function getPackageLevelRank(?string $code): int
    {
        return match (strtolower($code ?? '')) {
            'pro', 'expert' => 3,
            'intermediate', 'middle' => 2,
            'basic', 'starter' => 1,
            default => 0,
        };
    }

    private function getLessonLevelRank(?string $level): int
    {
        return match (strtolower($level ?? 'basic')) {
            'pro', 'expert' => 3,
            'intermediate' => 2,
            default => 1,
        };
    }

    public function home(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!$membership->hasFeature('course.access')) {
            return view('student.app.no-access', ['merchant' => $merchant]);
        }

        $courses = Course::query()
            ->where('merchant_id', $merchant->id)
            ->where('status', 'published')
            ->orderBy('sort_order')
            ->get();

        return view('student.app.home', compact('merchant', 'membership', 'courses'));
    }

    public function course(Request $request, Merchant $merchant, Course $course)
    {
        $user = Auth::guard('student')->user();
        abort_if((int) $course->merchant_id !== (int) $merchant->id, 404);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->with('package')
            ->firstOrFail();

        if (!$membership->hasFeature('course.access')) {
             return redirect()->route('student.app.home', $merchant->slug)
                ->with('error', 'Upgrade paket Anda.');
        }

        $course->load(['modules' => function ($query) {
            $query->orderBy('sort_order', 'asc')
                  ->with(['lessons' => function ($q) {
                      $q->where('is_published', true)->orderBy('sort_order', 'asc');
                  }]);
        }]);

        $progress = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $course->lessons()->pluck('lessons.id'))
            ->get()
            ->keyBy('lesson_id');

        $userRank = $this->getPackageLevelRank($membership->package?->code);

        return view('student.app.course', [
            'merchant' => $merchant,
            'course' => $course,
            'membership' => $membership,
            'progress' => $progress,
            'userRank' => $userRank,
        ]);
    }

    public function lesson(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);
        abort_unless($lesson->is_published, 404);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->with('package')
            ->firstOrFail();

        // Gating Core Access
        if (!$membership->hasFeature('course.access')) abort(403);

        $userRank = $this->getPackageLevelRank($membership->package?->code);
        $lessonRank = $this->getLessonLevelRank($lesson->level);

        if ($lessonRank > $userRank && !$lesson->is_preview) {
            return back()->with('error', 'Materi ini terkunci untuk paket Anda.');
        }

        $lesson->load('module.course');

        // --- SEQUENTIAL ACCESS CHECK (PERBAIKAN UTAMA) ---
        $prev = Lesson::query()
            ->where('merchant_id', $merchant->id)
            ->where('module_id', $lesson->module_id)
            ->where('is_published', true)
            ->where('sort_order', '<', $lesson->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prev) {
            $prevProgress = LessonProgress::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $prev->id)
                ->first();

            // Cek apakah progress ada
            $isPrevComplete = false;
            
            if ($prevProgress) {
                // Syarat 1: Video (Jika wajib full, cek video_completed_at)
                $videoOk = !$prev->require_watch_full || $prevProgress->video_completed_at;
                
                // Syarat 2: Quiz (Jika wajib lulus, cek quiz_passed_at)
                $quizOk = !$prev->require_quiz_pass || $prevProgress->quiz_passed_at;

                if ($videoOk && $quizOk) {
                    $isPrevComplete = true;
                }
            }

            if (!$isPrevComplete) {
                return redirect()->route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id])
                    ->with('locked', 'Selesaikan materi dan kuis sebelumnya terlebih dahulu.');
            }
        }
        // ------------------------------------------------

        $progress = LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        
        $canTakeQuiz = $membership->hasFeature('quiz');
        $canWatchVideo = $membership->hasFeature('video.streaming');
        
        $quiz = Quiz::where('lesson_id', $lesson->id)->first();
        
        $nextLesson = Lesson::query()
            ->where('module_id', $lesson->module_id)
            ->where('is_published', true)
            ->where('sort_order', '>', $lesson->sort_order)
            ->orderBy('sort_order', 'asc')
            ->first();

        return view('student.app.lesson', compact(
            'merchant', 
            'lesson', 
            'progress', 
            'canTakeQuiz',
            'canWatchVideo',
            'nextLesson',
            'quiz'
        ));
    }

    // Method baru untuk menangani update progress dari Video Player
    public function progress(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        $data = $request->validate([
            'watched_seconds' => 'required|numeric',
            'duration_seconds' => 'required|numeric',
            'last_position_seconds' => 'nullable|numeric',
        ]);

        $progress = LessonProgress::firstOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
        );

        // Update tracking video
        $progress->watched_seconds = max($progress->watched_seconds, $data['watched_seconds']);
        $progress->last_position_seconds = $data['last_position_seconds'] ?? 0;
        
        // Hitung persentase
        $duration = $data['duration_seconds'] > 0 ? $data['duration_seconds'] : 1;
        $percent = ($progress->watched_seconds / $duration) * 100;
        $progress->watched_percent = min(100, round($percent));

        // Tandai Video Selesai jika > 90% (atau threshold lain)
        if ($progress->watched_percent >= 90 && !$progress->video_completed_at) {
            $progress->video_completed_at = now();
        }

        // --- CEK PENYELESAIAN PELAJARAN (COMPLETED_AT) ---
        // Syarat 1: Video Selesai (atau tidak wajib)
        $videoDone = !$lesson->require_watch_full || $progress->video_completed_at;
        
        // Syarat 2: Kuis Lulus (atau tidak wajib)
        $quizDone = !$lesson->require_quiz_pass || $progress->quiz_passed_at;

        if ($videoDone && $quizDone) {
            if (!$progress->completed_at) {
                $progress->completed_at = now();
            }
        }
        // -------------------------------------------------

        $progress->save();

        return response()->json([
            'status' => 'success',
            'watched_percent' => $progress->watched_percent,
            'completed_at' => $progress->completed_at,
        ]);
    }
}