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
    public function home(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();

        $membership = Membership::query()
            ->where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->first();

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
            'modules',
            'lessonsByModule',
            'progress'
        ));
    }

    public function lesson(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();

        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $lesson->loadMissing('module');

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

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        return view('student.app.lesson', compact('merchant', 'lesson', 'progress'));
    }
}
