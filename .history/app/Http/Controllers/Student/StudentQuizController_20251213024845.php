<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentQuizController extends Controller
{
    private function merchantOrFail(Request $request)
    {
        // SetMerchantContext harusnya sudah set merchant di container / request attribute,
        // tapi aman: kita ambil dari route param binding yang sudah berjalan di project kamu.
        return $request->route('merchant');
    }

    private function ensureQuizFeatureEnabled($merchant): void
    {
        if (!$merchant || !method_exists($merchant, 'featureEnabled') || !$merchant->featureEnabled('quiz')) {
            abort(403, 'Quiz feature is not enabled for this merchant.');
        }
    }

    private function passedForLesson(int $merchantId, int $lessonId, int $userId): bool
    {
        return QuizAttempt::query()
            ->where('merchant_id', $merchantId)
            ->where('lesson_id', $lessonId)
            ->where('user_id', $userId)
            ->where('is_passed', 1)
            ->exists();
    }

    public function show(Request $request, Lesson $lesson): JsonResponse
    {
        $merchant = $this->merchantOrFail($request);
        $this->ensureQuizFeatureEnabled($merchant);

        // Kalau lesson mewajibkan quiz pass, tapi quiz belum diset, jangan 500.
        $quiz = Quiz::query()
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        if (!$quiz) {
            return response()->json([
                'ok' => false,
                'code' => 'QUIZ_NOT_CONFIGURED',
                'message' => 'Quiz belum dikonfigurasi untuk lesson ini.',
            ], 404);
        }

        $questions = QuizQuestion::query()
            ->with(['options:id,question_id,label']) // jangan kirim is_correct ke client
            ->where('merchant_id', $merchant->id)
            ->where('quiz_id', $quiz->id)
            ->orderBy('sort_order')
            ->get(['id', 'quiz_id', 'question', 'sort_order']);

        return response()->json([
            'ok' => true,
            'quiz' => [
                'id' => $quiz->id,
                'lesson_id' => $quiz->lesson_id,
                'title' => $quiz->title,
                'passing_score' => (int) $quiz->passing_score,
                'questions' => $questions->map(function ($q) {
                    return [
                        'id' => $q->id,
                        'question' => $q->question,
                        'sort_order' => (int) $q->sort_order,
                        'options' => $q->options->map(fn ($o) => [
                            'id' => $o->id,
                            'label' => $o->label,
                        ])->values(),
                    ];
                })->values(),
            ],
        ]);
    }

    public function submit(Request $request, Lesson $lesson): JsonResponse
    {
        $merchant = $this->merchantOrFail($request);

        // Jika lesson require quiz pass tapi feature quiz OFF -> beneran lock (kokoh).
        if ((int) $lesson->require_quiz_pass === 1) {
            if (!$merchant || !method_exists($merchant, 'featureEnabled') || !$merchant->featureEnabled('quiz')) {
                return response()->json([
                    'ok' => false,
                    'code' => 'QUIZ_FEATURE_DISABLED',
                    'message' => 'Quiz dinonaktifkan untuk merchant ini, sehingga lesson yang mewajibkan quiz tidak bisa diselesaikan.',
                ], 403);
            }
        }

        $this->ensureQuizFeatureEnabled($merchant);

        $user = $request->user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $quiz = Quiz::query()
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        if (!$quiz) {
            return response()->json([
                'ok' => false,
                'code' => 'QUIZ_NOT_CONFIGURED',
                'message' => 'Quiz belum dikonfigurasi untuk lesson ini.',
            ], 404);
        }

        $payload = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);

        // Ambil semua question + correct option dari DB (server-side truth)
        $questions = QuizQuestion::query()
            ->with(['options:id,question_id,is_correct'])
            ->where('merchant_id', $merchant->id)
            ->where('quiz_id', $quiz->id)
            ->get(['id', 'quiz_id']);

        if ($questions->isEmpty()) {
            return response()->json([
                'ok' => false,
                'code' => 'QUIZ_EMPTY',
                'message' => 'Quiz tidak memiliki pertanyaan.',
            ], 409);
        }

        $correctMap = [];
        foreach ($questions as $q) {
            $correct = $q->options->firstWhere('is_correct', 1);
            $correctMap[$q->id] = $correct?->id;
        }

        // Hitung skor: jawaban yang question_id tidak termasuk quiz ini -> diabaikan
        $total = count($correctMap);
        $correctCount = 0;

        foreach ($payload['answers'] as $a) {
            $qid = (int) $a['question_id'];
            $oid = (int) $a['option_id'];

            if (!array_key_exists($qid, $correctMap)) {
                continue;
            }

            if ($correctMap[$qid] && $correctMap[$qid] === $oid) {
                $correctCount++;
            }
        }

        $score = (int) round(($correctCount / max(1, $total)) * 100);
        $isPassed = $score >= (int) $quiz->passing_score;

        $attempt = QuizAttempt::create([
            'merchant_id' => $merchant->id,
            'quiz_id' => $quiz->id,
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'score' => $score,
            'is_passed' => $isPassed ? 1 : 0,
            'answers' => $payload['answers'],
        ]);

        return response()->json([
            'ok' => true,
            'attempt' => [
                'id' => $attempt->id,
                'score' => (int) $attempt->score,
                'is_passed' => (bool) $attempt->is_passed,
                'passing_score' => (int) $quiz->passing_score,
                'correct' => (int) $correctCount,
                'total' => (int) $total,
            ],
        ]);
    }

    public function status(Request $request, Lesson $lesson): JsonResponse
    {
        $merchant = $this->merchantOrFail($request);

        // status harus konsisten dengan gating feature
        if (!$merchant || !method_exists($merchant, 'featureEnabled') || !$merchant->featureEnabled('quiz')) {
            return response()->json([
                'ok' => true,
                'enabled' => false,
                'passed' => false,
                'latest_attempt' => null,
            ]);
        }

        $user = $request->user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $latest = QuizAttempt::query()
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $passed = $this->passedForLesson($merchant->id, $lesson->id, $user->id);

        return response()->json([
            'ok' => true,
            'enabled' => true,
            'passed' => $passed,
            'latest_attempt' => $latest ? [
                'id' => $latest->id,
                'score' => (int) $latest->score,
                'is_passed' => (bool) $latest->is_passed,
                'created_at' => $latest->created_at?->toISOString(),
            ] : null,
        ]);
    }
}
