<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Merchant;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAppController extends Controller
{
    /**
     * Dashboard Utama Student
     */
    public function home(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();

        // 1. Ambil Membership user saat ini
        /** @var Membership $membership */
        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // 2. GATING: Cek apakah boleh akses course secara umum
        if (! $membership->hasFeature('course.access')) {
            return view('student.app.no-access', [
                'merchant' => $merchant,
                'message' => 'Paket Anda tidak memiliki akses ke materi pembelajaran.',
            ]);
        }

        // 3. Load Courses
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
            ->firstOrFail();

        // GATING CHECK: Akses Course
        if (! $membership->hasFeature('course.access')) {
             return redirect()->route('student.app.home', $merchant->slug)
                ->with('error', 'Upgrade paket Anda untuk mengakses course ini.');
        }

        // Load Data (Logic lama dipertahankan agar View tidak rusak)
        $modules = Module::query()
            ->where('merchant_id', $merchant->id)
            ->where('course_id', $course->id)
            ->orderBy('sort_order')
            ->get();

        $lessonsByModule = [];
        foreach ($modules as $m) {
            $lessonsByModule[$m->id] = Lesson::query()
                ->where('merchant_id', $merchant->id)
                ->where('module_id', $m->id)
                ->where('status', 'published')
                ->orderBy('sort_order')
                ->get();
        }

        $progress = LessonProgress::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('lesson_id');

        return view('student.app.course', compact(
            'merchant',
            'course',
            'membership', // Added: membership dipass ke view untuk cek fitur lain
            'modules',
            'lessonsByModule',
            'progress'
        ));
    }

    public function lesson(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();

        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // 1. GATING CHECK: Basic Access
        if (! $membership->hasFeature('course.access')) {
            abort(403, 'Akses ditolak.');
        }

        // 2. GATING CHECK: Feature Specific (Video)
        if ($lesson->type === 'video' && ! $membership->hasFeature('video.streaming')) {
            return back()->with('error', 'Paket Anda tidak mendukung streaming video. Silakan upgrade ke PRO.');
        }

        $lesson->loadMissing('module');

        // 3. Sequential Access Check (Logic lama: Prerequisite)
        $prev = Lesson::query()
            ->where('merchant_id', $merchant->id)
            ->where('module_id', $lesson->module_id)
            ->where('status', 'published')
            ->where('sort_order', '<', $lesson->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prev) {
            $prevProgress = LessonProgress::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $prev->id)
                ->first();

            if (! $prevProgress || ! $prevProgress->completed_at) {
                return redirect("/{$merchant->slug}/app/course/" . $lesson->module->course_id)
                    ->with('locked', 'Materi terkunci. Selesaikan materi sebelumnya dulu.');
            }
        }

        // 4. Record/Get Progress
        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        // 5. Quiz Access Check (Flag untuk View)
        $canTakeQuiz = $membership->hasFeature('quiz.attempt');

        return view('student.app.lesson', compact(
            'merchant',
            'lesson',
            'progress',
            'canTakeQuiz' // Added: Variable baru untuk view
        ));
    }
}