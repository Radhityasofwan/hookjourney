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

        // [FIX] Hitung total lessons dan completed lessons di sini
        $totalLessons = $course->modules->sum(fn($m) => $m->lessons->where('is_published', true)->count());
        $completedCount = $progress->whereNotNull('completed_at')->count();

        $userRank = $this->getPackageLevelRank($membership->package?->code);

        return view('student.app.course', [
            'merchant' => $merchant,
            'course' => $course,
            'membership' => $membership,
            'progress' => $progress,
            'userRank' => $userRank,
            // [NEW] Kirim data Course Progress yang akurat
            'totalLessons' => $totalLessons, 
            'completedCount' => $completedCount,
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

        if (!$membership->hasFeature('course.access')) abort(403);

        $userRank = $this->getPackageLevelRank($membership->package?->code);
        $lessonRank = $this->getLessonLevelRank($lesson->level);

        if ($lessonRank > $userRank && !$lesson->is_preview) {
            return back()->with('error', 'Materi ini terkunci untuk paket Anda.');
        }

        $lesson->load('module.course');

        // --- SEQUENTIAL ACCESS CHECK ---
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

            $isPrevComplete = false;
            
            if ($prevProgress) {
                $videoRequired = ($prev->type === 'video') && $prev->require_watch_full;
                $videoOk = !$videoRequired || $prevProgress->video_completed_at;
                
                $quizRequired = ($prev->type === 'quiz') || $prev->require_quiz_pass;
                $quizOk = !$quizRequired || $prevProgress->quiz_passed_at;

                if ($videoOk && $quizOk) {
                    $isPrevComplete = true;
                }
            }

            if (!$isPrevComplete) {
                return redirect()->route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id])
                    ->with('locked', 'Selesaikan materi dan kuis sebelumnya terlebih dahulu.');
            }
        }

        $progress = LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        
        $canTakeQuiz = $membership->hasFeature('quiz');
        $canWatchVideo = $membership->hasFeature('video.streaming');
        $canDownload = $membership->hasFeature('download_assets');
        
        $canViewComments = $membership->hasFeature('lesson_comments');
        
        // Cek Quiz Aktif
        $quiz = Quiz::where('lesson_id', $lesson->id)
            ->where('is_active', true) 
            ->first();
        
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
            'canDownload',
            'canViewComments',
            'nextLesson',
            'quiz'
        ));
    }
}