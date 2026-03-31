<?php

namespace App\Http\Middleware;

use App\Models\Lesson;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Closure;
use Illuminate\Http\Request;

class EnsureLessonQuizGate
{
    public function handle(Request $request, Closure $next)
    {
        /** @var Merchant|null $merchant */
        $merchant = $request->route('merchant');

        /** @var Lesson|null $lesson */
        $lesson = $request->route('lesson');

        // Kalau binding route belum jadi model, biarkan controller yang handle
        if (!$merchant instanceof Merchant || !$lesson instanceof Lesson) {
            return $next($request);
        }

        // Hanya berlaku kalau lesson require quiz pass
        if (!(bool) $lesson->require_quiz_pass) {
            return $next($request);
        }

        // Kalau fitur quiz OFF -> LOCK lesson
        if (!$merchant->featureEnabled('quiz')) {
            return response()->json([
                'message' => 'Lesson is locked because Quiz feature is disabled for this merchant.',
            ], 423);
        }

        // Quiz harus ada
        $quiz = Quiz::query()->where('lesson_id', $lesson->id)->first();
        if (!$quiz) {
            return response()->json([
                'message' => 'Lesson is locked because quiz is not configured.',
            ], 409);
        }

        // Jika request ini adalah "akses quiz" biarkan lewat
        if (str_contains($request->path(), "/lesson/{$lesson->id}/quiz")) {
            return $next($request);
        }

        // Untuk akses lesson/progress: wajib passed dulu?
        // ✅ Rekomendasi: allow lihat lesson, tapi LOCK untuk completion/progress final.
        // Karena kita belum tahu payload progress kamu, kita pakai rule aman:
        // kalau ada flag completed=1 / complete=true / status=completed -> wajib passed.
        $mustCheck = $request->boolean('completed')
            || $request->boolean('complete')
            || $request->input('status') === 'completed';

        if ($mustCheck) {
            $passed = QuizAttempt::query()
                ->where('user_id', auth()->id())
                ->where('quiz_id', $quiz->id)
                ->where('is_passed', true)
                ->exists();

            if (!$passed) {
                return response()->json([
                    'message' => 'You must pass the quiz before completing this lesson.',
                ], 423);
            }
        }

        return $next($request);
    }
}
