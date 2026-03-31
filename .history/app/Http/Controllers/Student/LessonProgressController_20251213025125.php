<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Merchant;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonProgressController extends Controller
{
    public function update(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Safety: route-binding bisa salah kalau ada slug collision / manual URL
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $data = $request->validate([
            'watched_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
            'last_position_seconds' => ['required', 'integer', 'min:0'],
        ]);

        $percent = min(
            100,
            (float) round(($data['watched_seconds'] / $data['duration_seconds']) * 100, 2)
        );

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            []
        );

        // keep the max watched_seconds supaya tidak mundur karena seek/back
        $progress->watched_seconds = max((int) ($progress->watched_seconds ?? 0), (int) $data['watched_seconds']);
        $progress->last_position_seconds = (int) $data['last_position_seconds'];
        $progress->watched_percent = max((float) ($progress->watched_percent ?? 0), $percent);

        if ($progress->watched_percent >= 100 && !$progress->video_completed_at) {
            $progress->video_completed_at = now();
        }

        // ===== Quiz gating (kokoh) =====
        $requireQuiz = (int) ($lesson->require_quiz_pass ?? 0) === 1;

        $quizFeatureEnabled = ($merchant && method_exists($merchant, 'featureEnabled'))
            ? (bool) $merchant->featureEnabled('quiz')
            : false;

        $quizPassed = false;
        $lockedReason = null;

        if ($requireQuiz) {
            if (!$quizFeatureEnabled) {
                // Feature quiz off, tapi lesson butuh quiz -> LOCK completion
                $lockedReason = 'Quiz dinonaktifkan untuk merchant ini, sehingga lesson yang mewajibkan quiz tidak bisa diselesaikan.';
            } else {
                $quizPassed = QuizAttempt::query()
                    ->where('merchant_id', $merchant->id)
                    ->where('lesson_id', $lesson->id)
                    ->where('user_id', $user->id)
                    ->where('is_passed', 1)
                    ->exists();

                // sinkronkan field lama progress (kalau masih dipakai)
                if ($quizPassed && !$progress->quiz_passed_at) {
                    $progress->quiz_passed_at = now();
                }
            }
        }

        // Completed hanya jika video complete + (tidak wajib quiz atau quiz passed)
        if ($progress->video_completed_at) {
            if (!$requireQuiz) {
                $progress->completed_at = $progress->completed_at ?? now();
            } else {
                if ($quizFeatureEnabled && $quizPassed) {
                    $progress->completed_at = $progress->completed_at ?? now();
                }
                // kalau lockedReason ada, atau quiz belum lulus, completed_at jangan diisi
            }
        }

        $progress->save();

        return response()->json([
            'ok' => true,

            'watched_percent' => (float) $progress->watched_percent,
            'video_completed_at' => (bool) $progress->video_completed_at,
            'completed_at' => (bool) $progress->completed_at,

            // extra info untuk UI
            'require_quiz_pass' => $requireQuiz,
            'quiz_feature_enabled' => $quizFeatureEnabled,
            'quiz_passed' => $quizPassed,
            'locked_reason' => $lockedReason,
            'can_complete' => (bool) $progress->completed_at,
        ]);
    }
}
