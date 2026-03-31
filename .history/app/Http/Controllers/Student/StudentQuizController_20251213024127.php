<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentQuizController extends Controller
{
    public function show(Merchant $merchant, Lesson $lesson)
    {
        if ((int) $lesson->merchant_id !== (int) $merchant->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        if (! $merchant->featureEnabled('quiz')) {
            return response()->json(['message' => 'Quiz feature is not available.'], 403);
        }

        $quiz = Quiz::query()
            ->where('lesson_id', $lesson->id)
            ->first();

        if (! $quiz) {
            return response()->json(['message' => 'Quiz not configured for this lesson.'], 404);
        }

        $quiz->load([
            'questions' => fn ($q) => $q->orderBy('sort_order'),
            'questions.options' => fn ($q) => $q->orderBy('id'),
        ]);

        $userId = optional(request()->user('student') ?? request()->user())->id;

        return response()->json([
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
            'user_id' => $userId,
        ]);
    }

    public function submit(Request $request, Merchant $merchant, Lesson $lesson)
    {
        if ((int) $lesson->merchant_id !== (int) $merchant->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        if (! $merchant->featureEnabled('quiz')) {
            return response()->json(['message' => 'Quiz feature is not available.'], 403);
        }

        $quiz = Quiz::query()
            ->where('lesson_id', $lesson->id)
            ->first();

        if (! $quiz) {
            return response()->json(['message' => 'Quiz not configured for this lesson.'], 404);
        }

        $user = $request->user('student') ?? $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);

        $quiz->load(['questions.options']);

        // Map jawaban benar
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

        // ✅ INSERT attempt baru dengan attempt_no yang auto naik
        $attempt = DB::transaction(function () use ($merchant, $quiz, $lesson, $user, $score, $passed, $data) {
            $lastAttemptNo = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->orderByDesc('attempt_no')
                ->value('attempt_no');

            $lastAttemptNo = (int) ($lastAttemptNo ?? 0);
            $nextAttemptNo = max(1, $lastAttemptNo + 1);

            return QuizAttempt::create([
                'merchant_id' => (int) $merchant->id,
                'quiz_id' => (int) $quiz->id,
                'lesson_id' => (int) $lesson->id,
                'user_id' => (int) $user->id,
                'attempt_no' => (int) $nextAttemptNo,
                'score' => (int) $score,
                'is_passed' => (bool) $passed,
                'answers' => $data['answers'],
            ]);
        });

        // sync progress kalau lulus
        if ($passed) {
            $progress = LessonProgress::firstOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                []
            );

            $progress->quiz_passed_at = $progress->quiz_passed_at ?? now();

            if ($progress->video_completed_at && (!$lesson->require_quiz_pass || $progress->quiz_passed_at)) {
                $progress->completed_at = $progress->completed_at ?? now();
            }

            $progress->save();
        }

        return response()->json([
            'quiz_id' => (int) $quiz->id,
            'lesson_id' => (int) $lesson->id,
            'attempt_no' => (int) $attempt->attempt_no,
            'score' => (int) $score,
            'passing_score' => (int) $quiz->passing_score,
            'passed' => (bool) $passed,
        ]);
    }
}
