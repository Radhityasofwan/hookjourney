<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAppController extends Controller
{
    public function home(Request $request, $merchant)
    {
        $m = $request->route('merchant');

        $user = Auth::guard('student')->user();
        if (! $user) {
            return redirect("/{$m->slug}/login");
        }

        $membership = Membership::where('merchant_id', $m->id)
            ->where('user_id', $user->id)
            ->first();

        $courses = Course::where('status', 'published')
            ->orderBy('sort_order')
            ->get();

        return view('student.app.home', [
            'merchant' => $m,
            'membership' => $membership,
            'courses' => $courses,
        ]);
    }

    public function course(Request $request, $merchant, Course $course)
    {
        $m = $request->route('merchant');

        $user = Auth::guard('student')->user();
        if (! $user) {
            return redirect("/{$m->slug}/login");
        }

        $modules = Module::where('course_id', $course->id)->orderBy('sort_order')->get();

        $lessonsByModule = [];
        foreach ($modules as $mod) {
            $lessonsByModule[$mod->id] = Lesson::where('module_id', $mod->id)
                ->where('status', 'published')
                ->orderBy('sort_order')
                ->get();
        }

        $progress = LessonProgress::where('user_id', $user->id)->get()->keyBy('lesson_id');

        return view('student.app.course', [
            'merchant' => $m,
            'course' => $course,
            'modules' => $modules,
            'lessonsByModule' => $lessonsByModule,
            'progress' => $progress,
        ]);
    }

    public function lesson(Request $request, $merchant, Lesson $lesson)
    {
        $m = $request->route('merchant');

        $user = Auth::guard('student')->user();
        if (! $user) {
            return redirect("/{$m->slug}/login");
        }

        // Safety tenant
        if ((int) $lesson->merchant_id !== (int) $m->id) {
            return redirect("/{$m->slug}/app")->with('error', 'Lesson tidak ditemukan.');
        }

        // Gating sederhana: lesson pertama di modul terbuka, sisanya harus completed lesson sebelumnya
        $prev = Lesson::where('module_id', $lesson->module_id)
            ->where('status', 'published')
            ->where('sort_order', '<', $lesson->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prev) {
            $prevProgress = LessonProgress::where('user_id', $user->id)
                ->where('lesson_id', $prev->id)
                ->first();

            if (! $prevProgress || ! $prevProgress->completed_at) {
                return redirect("/{$m->slug}/app/course/" . $lesson->module->course_id)
                    ->with('locked', 'Materi terkunci. Selesaikan materi sebelumnya dulu.');
            }
        }

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        return view('student.app.lesson', [
            'merchant' => $m,
            'lesson' => $lesson,
            'progress' => $progress,
        ]);
    }
}
