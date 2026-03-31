<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAppController extends Controller
{
    /**
     * Helper untuk menentukan hierarki level paket
     */
    private function getPackageLevelRank(?string $code): int
    {
        return match (strtolower($code ?? '')) {
            'pro', 'expert' => 3,
            'intermediate', 'middle' => 2,
            'basic', 'starter' => 1,
            default => 0, // No package / Unknown
        };
    }

    private function getLessonLevelRank(?string $level): int
    {
        return match (strtolower($level ?? 'basic')) {
            'pro', 'expert' => 3,
            'intermediate' => 2,
            default => 1, // Basic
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
            ->with('package') // Eager load package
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

        // Hitung Rank Paket User
        $userRank = $this->getPackageLevelRank($membership->package?->code);

        return view('student.app.course', [
            'merchant' => $merchant,
            'course' => $course,
            'membership' => $membership,
            'progress' => $progress,
            'userRank' => $userRank, // Pass ke view untuk UI Gembok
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

        // 1. Basic Gating
        if (!$membership->hasFeature('course.access')) abort(403);

        // 2. TIER GATING (New Logic)
        // Cek apakah level materi lebih tinggi dari paket user
        $userRank = $this->getPackageLevelRank($membership->package?->code);
        $lessonRank = $this->getLessonLevelRank($lesson->level);

        // Jika materi Pro (3) tapi user Basic (1), tolak.
        // Kecuali ini free preview (teaser).
        if ($lessonRank > $userRank && !$lesson->is_preview) {
            return back()->with('error', 'Materi ini terkunci untuk paket Anda. Silakan upgrade.');
        }

        $lesson->load('module.course');

        // 3. Sequential Access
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

            if (!$prevProgress || !$prevProgress->completed_at) {
                return redirect()->route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id])
                    ->with('locked', 'Selesaikan materi sebelumnya dulu.');
            }
        }

        $progress = LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $canTakeQuiz = $membership->hasFeature('quiz.attempt');
        
        $nextLesson = Lesson::query()
            ->where('module_id', $lesson->module_id)
            ->where('is_published', true)
            ->where('sort_order', '>', $lesson->sort_order)
            ->orderBy('sort_order', 'asc')
            ->first();

        return view('student.app.lesson', compact('merchant', 'lesson', 'progress', 'canTakeQuiz', 'nextLesson'));
    }
}