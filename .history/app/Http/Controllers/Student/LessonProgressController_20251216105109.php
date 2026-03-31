<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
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
        // Gunakan max() agar progress tidak mundur jika user mengulang video (seek back)
        $progress->watched_seconds = max((int) $progress->watched_seconds, (int) $data['watched_seconds']);
        $progress->last_position_seconds = (int) ($data['last_position_seconds'] ?? 0);
        
        // Hitung persentase
        $duration = $data['duration_seconds'] > 0 ? $data['duration_seconds'] : 1;
        $percent = ($progress->watched_seconds / $duration) * 100;
        
        // Update persentase (Cap di 100%)
        $progress->watched_percent = min(100, round($percent));

        // --- AUTO-COMPLETE LOGIC ---

        // 2. Logic Penandaan Video Selesai
        // Jika progress > 90%, tandai video_completed_at
        if ($progress->watched_percent >= 90) {
            if (!$progress->video_completed_at) {
                $progress->video_completed_at = now();
            }
        }

        // Logic Khusus Tipe TEXT:
        // Saat tombol "Tandai Selesai" diklik, JS mengirim watched = duration (100%).
        // Kita paksa video_completed_at terisi jika tipe text mencapai 99%+.
        if ($lesson->type === 'text' && $progress->watched_percent >= 99) {
             if (!$progress->video_completed_at) {
                 $progress->video_completed_at = now();
             }
        }

        // 3. Cek Syarat Kelulusan Lesson (Gating)
        
        // Syarat Video: Wajib jika tipe VIDEO dan setting require_watch_full aktif
        $videoRequired = ($lesson->type === 'video') && $lesson->require_watch_full;
        $videoDone = !$videoRequired || $progress->video_completed_at;
        
        // Syarat Kuis: Wajib jika tipe QUIZ atau setting require_quiz_pass aktif
        $quizRequired = ($lesson->type === 'quiz') || $lesson->require_quiz_pass;
        // Kita percaya pada quiz_passed_at yang diupdate oleh StudentQuizController
        $quizDone = !$quizRequired || $progress->quiz_passed_at;

        // 4. Final Check: Jika semua syarat terpenuhi, tandai Lesson Selesai (completed_at)
        if ($videoDone && $quizDone) {
            if (!$progress->completed_at) {
                $progress->completed_at = now();
            }
        }

        $progress->save();

        // RETURN JSON (Format Standar)
        // Menggunakan key 'status' => 'success' agar dikenali oleh JavaScript di view
        return response()->json([
            'status' => 'success', 
            'watched_percent' => (float) $progress->watched_percent,
            'video_completed_at' => (bool) $progress->video_completed_at,
            'completed_at' => (bool) $progress->completed_at,
        ]);
    }
}