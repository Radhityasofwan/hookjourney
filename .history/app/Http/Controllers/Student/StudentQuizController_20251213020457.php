<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentQuizController extends Controller
{
    public function show(Merchant $merchant, Lesson $lesson)
    {
        // Safety: pastikan lesson milik merchant
        if ((int) $lesson->merchant_id !== (int) $merchant->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        // Feature entitlement gating
        if (! $merchant->featureEnabled('quiz')) {
            return response()->json(['message' => 'Quiz feature is not available.'], 403);
        }

        $quiz = Quiz::query()
            ->where('lesson_id', $lesson->id)
            ->where('merchant_id', $merchant->id)
            ->first();

        if (! $quiz) {
            return response()->json(['message' => 'Quiz not configured for this lesson.'], 404);
        }

        // Load questions + options (hide is_correct)
        $quiz->load([
            'questions' => fn ($q) => $q->orderBy('sort_order'),
            'questions.options' => fn ($q) => $q->orderBy('id'),
        ]);

        $payload = [
            'quiz' => [
                'id' => $quiz->id,
                'lesson_id' => $quiz->lesson_id,
                'title' => $quiz->title,
                'passing_score' => (int) $quiz->passing_score,
                'questions' => $quiz->questions->map(function ($question) {
                    return [
                        'id' => $question->id,
                        'question' => $question->question,
                        'sort_order' => (int) $question->sort_order,
                        'options' => $question->options->map(fn ($opt) => [
                            'id' => $opt->id,
                            'label' => $opt->label,
                        ])->values(),
                    ];
                })->values(),
            ],
        ];

        return response()->json($payload);
    }

    public function submit(Request $request, Merchant $merchant, Lesson $lesson)
    {
        // Safety: pastikan lesson milik merchant
        if ((int) $lesson->merchant_id !== (int) $merchant->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        // Feature entitlement gating
        if (! $merchant->featureEnabled('quiz')) {
            return response()->json(['message' => 'Quiz feature is not available.'], 403);
        }

        $quiz = Quiz::query()
            ->where('lesson_id', $lesson->id)
            ->where('merchant_id', $merchant->id)
            ->first();

        if (! $quiz) {
            return response()->json(['message' => 'Quiz not configured for this lesson.'], 404);
        }

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);

        $quiz->load(['questions.options']);

        $correctMap = [];
        foreach ($quiz->questions as $q) {
            $correctOpt = $q->options->firstWhere('is_correct', 1);
            if ($correctOpt) {
                $correctMap[(int) $q->id] = (int) $correctOpt->id;
            }
        }

        $total = max(1, count($correctMap));
        $correct = 0;

        foreach ($data['answers'] as $ans) {
            $qid = (int) $ans['question_id'];
            $oid = (int) $ans['option_id'];
            if (isset($correctMap[$qid]) && $correctMap[$qid] === $oid) {
                $correct++;
            }
        }

        $score = (int) round(($correct / $total) * 100);
        $passed = $score >= (int) $quiz->passing_score;

        $userId = Auth::guard('student')->id(); // ✅ konsisten student guard
        if (! $userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        QuizAttempt::create([
            'merchant_id' => $merchant->id,
            'quiz_id' => $quiz->id,
            'lesson_id' => $lesson->id,
            'user_id' => $userId,
            'score' => $score,
            'is_passed' => $passed,
            'answers' => $data['answers'],
        ]);

        return response()->json([
            'quiz_id' => $quiz->id,
            'lesson_id' => $lesson->id,
            'score' => $score,
            'passing_score' => (int) $quiz->passing_score,
            'passed' => $passed,
        ]);
    }
}
