<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonProgressController extends Controller
{
    public function update(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $data = $request->validate([
            'watched_seconds' => 'required|numeric|min:0',
            'duration_seconds' => 'required|numeric|min:1',
            'last_position_seconds' => 'nullable|numeric|min:0',
        ]);

        $progress = LessonProgress::firstOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
        );

        $progress->watched_seconds = max((int) $progress->watched_seconds, (int) $data['watched_seconds']);
        $progress->last_position_seconds = (int) ($data['last_position_seconds'] ?? 0);
        
        $duration = $data['duration_seconds'] > 0 ? $data['duration_seconds'] : 1;
        $percent = ($progress->watched_seconds / $duration) * 100;
        
        $progress->watched_percent = min(100, round($percent));

        // --- AUTO-COMPLETE LOGIC ---

        if ($progress->watched_percent >= 90) {
            if (!$progress->video_completed_at) {
                $progress->video_completed_at = now();
            }
        }
        if ($lesson->type === 'text' && $progress->watched_percent >= 99) {
             if (!$progress->video_completed_at) {
                 $progress->video_completed_at = now();
             }
        }

        $videoRequired = ($lesson->type === 'video') && $lesson->require_watch_full;
        $videoDone = !$videoRequired || $progress->video_completed_at;
        
        $quizRequired = ($lesson->type === 'quiz') || $lesson->require_quiz_pass;
        $quizDone = !$quizRequired || $progress->quiz_passed_at;

        if ($videoDone && $quizDone) {
            if (!$progress->completed_at) {
                $progress->completed_at = now();
            }
        }

        $progress->save();

        // ------------------------------------------
        // [NEW LOGIC] Cek apakah Course sudah 100% selesai
        // ------------------------------------------
        if ($progress->completed_at) {
            $course = Course::with('lessons')->findOrFail($lesson->module->course_id);
            $totalLessons = $course->lessons->where('is_published', true)->count();
            
            $completedCount = LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $course->lessons()->pluck('lessons.id'))
                ->whereNotNull('completed_at')
                ->count();

            if ($totalLessons > 0 && $completedCount === $totalLessons) {
                // Course Selesai! Kirim sinyal ke frontend untuk redirect
                return response()->json([
                    'status' => 'success', 
                    'completed_at' => (bool) $progress->completed_at,
                    'course_completed' => true, // Kirim flag khusus
                ]);
            }
        }
        // ------------------------------------------

        return response()->json([
            'status' => 'success', 
            'watched_percent' => (float) $progress->watched_percent,
            'completed_at' => (bool) $progress->completed_at,
            'course_completed' => false,
        ]);
    }
}