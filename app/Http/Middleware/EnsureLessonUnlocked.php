<?php

namespace App\Http\Middleware;

use App\Models\Lesson;
use App\Models\LessonProgress;
use Closure;
use Illuminate\Http\Request;

class EnsureLessonUnlocked
{
    public function handle(Request $request, Closure $next)
    {
        $merchant = $request->route('merchant');
        /** @var Lesson $lesson */
        $lesson = $request->route('lesson');
        $user = $request->user();

        abort_unless($lesson && $lesson->merchant_id === $merchant->id, 404);

        // Gating berdasarkan prerequisites lesson sebelumnya (asumsi kamu sudah punya)
        // Minimal: cek lesson sebelumnya dalam module berdasarkan sort_order
        $prev = Lesson::where('merchant_id', $merchant->id)
            ->where('module_id', $lesson->module_id)
            ->where('sort_order', '<', $lesson->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prev) {
            $p = LessonProgress::where('merchant_id', $merchant->id)
                ->where('lesson_id', $prev->id)
                ->where('user_id', $user->id)
                ->first();

            $watchedOk = $prev->require_watch_full ? ((int) ($p->watched_percent ?? 0) >= 100) : true;

            // ✅ quiz gate prev lesson (kalau prev require quiz)
            $quizOk = true;
            if ($prev->require_quiz_pass) {
                if (! $merchant->featureEnabled('quiz')) {
                    $quizOk = false; // fitur dimatikan => tetap terkunci
                } else {
                    $quizOk = (bool) ($p && $p->quiz_passed_at);
                }
            }

            if (!($watchedOk && $quizOk)) {
                return redirect("/{$merchant->slug}/app")
                    ->with('error', 'Materi terkunci. Selesaikan materi sebelumnya terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
