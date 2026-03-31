<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentQuizController extends Controller
{
    public function show(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        abort_if(!$membership->hasFeature('quiz.attempt'), 403, 'Fitur kuis tidak tersedia di paket Anda.');

        $quiz = Quiz::with(['questions.options'])
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        $payload = [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passing_score' => $quiz->passing_score,
            ],
            'questions' => $quiz->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'type' => $q->type ?? 'single_choice', // Fallback for old data
                    'question' => $q->question,
                    'options' => $q->options->map(fn ($opt) => [
                        'id' => $opt->id,
                        'label' => $opt->label, 
                    ]),
                ];
            }),
        ];

        if ($request->wantsJson()) return response()->json($payload);

        return view('student.quiz.show', compact('merchant', 'lesson', 'payload'));
    }

    public function submit(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        abort_if(!$membership->hasFeature('quiz.attempt'), 403);

        $quiz = Quiz::with(['questions.options'])
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        $data = $request->validate([
            'answers' => ['required', 'array'], 
        ]);

        $userAnswers = $data['answers']; // Format: { qId: val }
        $correctCount = 0;
        $totalQuestions = $quiz->questions->count();

        foreach ($quiz->questions as $q) {
            $uAns = $userAnswers[$q->id] ?? null;
            $qType = $q->type ?? 'single_choice';

            // 1. Single Choice & Boolean (Value = Option ID)
            if (in_array($qType, ['single_choice', 'boolean'])) {
                $correctOpt = $q->options->where('is_correct', true)->first();
                if ($correctOpt && (int)$uAns === $correctOpt->id) {
                    $correctCount++;
                }
            }
            
            // 2. Multiple Choice (Value = Array of Option IDs)
            elseif ($qType === 'multiple_choice') {
                if (is_array($uAns)) {
                    // Ambil semua ID benar dari DB
                    $correctIds = $q->options->where('is_correct', true)->pluck('id')->all();
                    $submittedIds = array_map('intval', $uAns);

                    // Sort agar urutan tidak masalah
                    sort($correctIds);
                    sort($submittedIds);

                    // Harus sama persis (Strict)
                    if ($correctIds === $submittedIds) {
                        $correctCount++;
                    }
                }
            }

            // 3. Short Answer (Value = String text)
            elseif ($qType === 'short_answer') {
                if (is_string($uAns)) {
                    $uText = mb_strtolower(trim($uAns));
                    // Cek apakah cocok dengan salah satu variasi jawaban benar
                    $isMatch = $q->options->contains(function ($opt) use ($uText) {
                        return mb_strtolower(trim($opt->label)) === $uText;
                    });

                    if ($isMatch) $correctCount++;
                }
            }
        }

        $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
        $isPassed = $score >= $quiz->passing_score;

        DB::transaction(function () use ($merchant, $lesson, $quiz, $user, $score, $isPassed, $userAnswers) {
            QuizAttempt::create([
                'merchant_id' => $merchant->id,
                'quiz_id' => $quiz->id,
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'score' => $score,
                'is_passed' => $isPassed,
                'answers' => json_encode($userAnswers),
            ]);

            if ($isPassed) {
                $progress = LessonProgress::firstOrCreate(
                    ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
                );
                
                if (!$progress->quiz_passed_at) {
                    $progress->quiz_passed_at = now();
                    if (!$lesson->require_watch_full || $progress->video_completed_at) {
                        $progress->completed_at = now();
                    }
                    $progress->save();
                }
            }
        });

        return response()->json([
            'score' => $score,
            'is_passed' => $isPassed,
            'passing_score' => $quiz->passing_score
        ]);
    }
}