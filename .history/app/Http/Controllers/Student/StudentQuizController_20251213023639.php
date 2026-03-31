<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentQuizController extends Controller
{
    public function show(Merchant $merchant, Lesson $lesson)
    {
        // Safety: pastikan lesson milik merchant
        if ((int) $lesson->merchant_id !== (int) $merchant->id) {
            return response()->json(['message' => 'Lesson not found for this merchant.'], 404);
        }

        // Feature entitlement gating (pakai method yang sudah kamu buat di Merchant)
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
        // Safety: pastikan lesson milik merchant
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

        // Build map jawaban benar (question_id => correct_option_id)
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

        // ✅ FIX UTAMA: set attempt_no agar tidak tabrakan unique (quiz_id, user_id, attempt_no)
        $attempt = DB::transaction(function () use ($merchant, $quiz, $lesson, $user, $score, $passed, $data) {
            $lastAttemptNo = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->max('attempt_no');

            $nextAttemptNo = ((int) $lastAttemptNo) + 1;
            if ($nextAttemptNo < 1) {
                $nextAttemptNo = 1;
            }

            return QuizAttempt::create([
                'merchant_id' => $merchant->id,
                'quiz_id' => $quiz->id,
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'attempt_no' => $nextAttemptNo,
                'score' => $score,
                'is_passed' => $passed,
                'answers' => $data['answers'],
            ]);
        });

        // ✅ Sync ke progress supaya gating lesson unlock jalan
        if ($passed) {
            $progress = LessonProgress::firstOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                []
            );

            if (! $progress->quiz_passed_at) {
                $progress->quiz_passed_at = now();
            }

            // completed_at jika video sudah selesai dan quiz (kalau wajib) sudah lulus
            if ($progress->video_completed_at && (!$lesson->require_quiz_pass || $progress->quiz_passed_at)) {
                $progress->completed_at = $progress->completed_at ?? now();
            }

            $progress->save();
        }

        return response()->json([
            'quiz_id' => $quiz->id,
            'lesson_id' => $lesson->id,
            'attempt_no' => (int) $attempt->attempt_no,
            'score' => $score,
            'passing_score' => (int) $quiz->passing_score,
            'passed' => $passed,
        ]);
    }
}
