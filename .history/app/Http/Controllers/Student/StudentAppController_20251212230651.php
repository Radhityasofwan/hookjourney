<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\Membership;
use Illuminate\Http\Request;

class StudentAppController extends Controller
{
    public function home(Request $request, $merchant)
    {
        $membership = Membership::where('user_id', $request->user()->id)->first();

        $courses = Course::where('status', 'published')->orderBy('sort_order')->get();

        return view('student.app.home', [
            'merchant' => $request->route('merchant'),
            'membership' => $membership,
            'courses' => $courses,
        ]);
    }

    public function course(Request $request, $merchant, Course $course)
    {
        $modules = Module::where('course_id', $course->id)->orderBy('sort_order')->get();

        $lessonsByModule = [];
        foreach ($modules as $m) {
            $lessonsByModule[$m->id] = Lesson::where('module_id', $m->id)
                ->where('status', 'published')
                ->orderBy('sort_order')
                ->get();
        }

        $progress = LessonProgress::where('user_id', $request->user()->id)->get()->keyBy('lesson_id');

        return view('student.app.course', [
            'merchant' => $request->route('merchant'),
            'course' => $course,
            'modules' => $modules,
            'lessonsByModule' => $lessonsByModule,
            'progress' => $progress,
        ]);
    }

    public function lesson(Request $request, $merchant, Lesson $lesson)
    {
        // Gating sederhana: lesson pertama di modul terbuka, sisanya harus completed lesson sebelumnya
        $prev = Lesson::where('module_id', $lesson->module_id)
            ->where('status', 'published')
            ->where('sort_order', '<', $lesson->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prev) {
            $prevProgress = LessonProgress::where('user_id', $request->user()->id)
                ->where('lesson_id', $prev->id)
                ->first();

            if (! $prevProgress || ! $prevProgress->completed_at) {
                return redirect("/{$request->route('merchant')->slug}/app/course/" . $lesson->module->course_id)
                    ->with('locked', 'Materi terkunci. Selesaikan materi sebelumnya dulu.');
            }
        }

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            []
        );

        return view('student.app.lesson', [
            'merchant' => $request->route('merchant'),
            'lesson' => $lesson,
            'progress' => $progress,
        ]);
    }
}
