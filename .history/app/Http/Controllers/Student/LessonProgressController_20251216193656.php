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

        // Safety Check: Pastikan lesson milik merchant ini
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        // Validasi input
        $data = $request->validate([
            'watched_seconds' => 'required|numeric|min:0',
            'duration_seconds' => 'required|numeric|min:1',
            'last_position_seconds' => 'nullable|numeric|min:0',
        ]);

        $progress = LessonProgress::firstOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
        );

        // 1. Update Tracking Waktu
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

        // 3. Cek Syarat Kelulusan Lesson (Gating)
        $videoRequired = ($lesson->type === 'video') && $lesson->require_watch_full;
        $videoDone = !$videoRequired || $progress->video_completed_at;
        
        $quizRequired = ($lesson->type === 'quiz') || $lesson->require_quiz_pass;
        $quizDone = !$quizRequired || $progress->quiz_passed_at;

        // 4. Final Check: Lesson Selesai
        if ($videoDone && $quizDone) {
            if (!$progress->completed_at) {
                $progress->completed_at = now();
            }
        }

        $progress->save();

        // ------------------------------------------
        // [NEW LOGIC] Cek apakah Course sudah 100% selesai
        // ------------------------------------------
        $courseCompleted = false;
        
        if ($progress->completed_at) {
            // Kita perlu ambil Course melalui Lesson -> Module
            $lesson->load('module.course');
            $course = $lesson->module->course;
            
            // Re-check completion status
            $totalLessons = $course->lessons->where('is_published', true)->count();
            
            $completedCount = LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $course->lessons()->pluck('lessons.id'))
                ->whereNotNull('completed_at')
                ->count();

            if ($totalLessons > 0 && $completedCount === $totalLessons) {
                $courseCompleted = true; // Set flag
            }
        }
        // ------------------------------------------

        // RETURN JSON
        return response()->json([
            'status' => 'success', 
            'watched_percent' => (float) $progress->watched_percent,
            'video_completed_at' => (bool) $progress->video_completed_at,
            'completed_at' => (bool) $progress->completed_at,
            'course_completed' => $courseCompleted, // Kirim flag khusus
        ]);
    }
}