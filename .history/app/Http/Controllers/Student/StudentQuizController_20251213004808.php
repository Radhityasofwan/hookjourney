<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use Illuminate\Http\Request;

class StudentQuizController extends Controller
{
    public function show(Request $request, $merchant, Lesson $lesson)
    {
        $merchant = $request->route('merchant');

        // feature check
        if (! $merchant->featureEnabled('quiz')) {
            abort(403, 'Fitur quiz sedang nonaktif untuk kelas ini.');
        }

        // hanya lesson milik merchant
        abort_unless($lesson->merchant_id === $merchant->id, 404);

        $quiz = Quiz::where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->with(['questions.options'])
            ->first();

        if (! $quiz) {
            abort(404, 'Quiz belum tersedia.');
        }

        // bentuk payload tanpa is_correct
        $payload = [
            'quiz_id' => $quiz->id,
            'title' => $quiz->title,
            'passing_score' => $quiz->passing_score,
            'questions' => $quiz->questions
                ->sortBy('sort_order')
                ->values()
                ->map(function ($q) {
                    return [
                        'id' => $q->id,
                        'question' => $q->question,
                        'options' => $q->options->values()->map(fn ($o) => [
                            'id' => $o->id,
                            'label' => $o->label,
                        ]),
                    ];
                }),
        ];

        return response()->json($payload);
    }

    public function submit(Request $request, $merchant, Lesson $lesson)
    {
        $merchant = $request->route('merchant');
        $user = $request->user();

        if (! $merchant->featureEnabled('quiz')) {
            abort(403, 'Fitur quiz sedang nonaktif untuk kelas ini.');
        }

        abort_unless($lesson->merchant_id === $merchant->id, 404);

        $quiz = Quiz::where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->with(['questions.options'])
            ->first();

        if (! $quiz) {
            abort(404, 'Quiz belum tersedia.');
        }

        $data = $request->validate([
            'answers' => ['required','array'],
            'answers.*.question_id' => ['required','integer'],
            'answers.*.option_id' => ['required','integer'],
        ]);

        // Map correct options
        $questions = $quiz->questions->keyBy('id');
        $total = $questions->count();
        $correct = 0;

        foreach ($data['answers'] as $ans) {
            $qid = (int) $ans['question_id'];
            $oid = (int) $ans['option_id'];
            if (! $questions->has($qid)) continue;

            $q = $questions[$qid];
            $opt = $q->options->firstWhere('id', $oid);
            if ($opt && $opt->is_correct) $correct++;
        }

        $score = $total > 0 ? (int) floor(($correct / $total) * 100) : 0;
        $passed = $score >= (int) $quiz->passing_score;

        // Save attempt
        $attempt = QuizAttempt::create([
            'merchant_id' => $merchant->id,
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'score' => $score,
            'passed' => $passed,
            'submitted_at' => now(),
        ]);

        foreach ($data['answers'] as $ans) {
            QuizAttemptAnswer::create([
                'merchant_id' => $merchant->id,
                'attempt_id' => $attempt->id,
                'question_id' => (int) $ans['question_id'],
                'option_id' => (int) $ans['option_id'],
            ]);
        }

        // update lesson_progress
        $progress = LessonProgress::firstOrCreate(
            ['merchant_id' => $merchant->id, 'lesson_id' => $lesson->id, 'user_id' => $user->id],
            ['watched_percent' => 0]
        );

        if ($passed) {
            $progress->quiz_passed_at = now();
            // Jika video sudah complete atau lesson bukan video, tandai complete
            if ($progress->watched_percent >= 100 || $lesson->content_type !== 'video') {
                $progress->completed_at = now();
            }
            $progress->save();
        }

        return response()->json([
            'score' => $score,
            'correct' => $correct,
            'total' => $total,
            'passed' => $passed,
        ]);
    }
}
