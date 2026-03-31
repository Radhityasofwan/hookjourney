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

        // Gating
        abort_if(!$membership->hasFeature('quiz.attempt'), 403, 'Fitur kuis tidak tersedia di paket Anda.');

        $quiz = Quiz::with(['questions.options'])
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        // Siapkan Payload untuk Frontend
        $payload = [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passing_score' => $quiz->passing_score,
            ],
            'questions' => $quiz->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'question' => $q->question,
                    'options' => $q->options->map(fn ($opt) => [
                        'id' => $opt->id,
                        'label' => $opt->label, // Jangan kirim is_correct!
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
            'answers' => ['required', 'array'], // Format: { question_id: option_id }
        ]);

        $answers = $data['answers'];
        $correctCount = 0;
        $totalQuestions = $quiz->questions->count();

        // Kalkulasi Score
        foreach ($quiz->questions as $q) {
            $userAnswerId = (int) ($answers[$q->id] ?? 0);
            // Cari opsi yang benar di DB
            $correctOption = $q->options->where('is_correct', true)->first();
            
            if ($correctOption && $correctOption->id === $userAnswerId) {
                $correctCount++;
            }
        }

        $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
        $isPassed = $score >= $quiz->passing_score;

        DB::transaction(function () use ($merchant, $lesson, $quiz, $user, $score, $isPassed, $answers) {
            // 1. Simpan Attempt
            QuizAttempt::create([
                'merchant_id' => $merchant->id,
                'quiz_id' => $quiz->id,
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'score' => $score,
                'is_passed' => $isPassed,
                'answers' => json_encode($answers),
            ]);

            // 2. Update Progress Lesson
            if ($isPassed) {
                $progress = LessonProgress::firstOrCreate(
                    ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
                );
                
                if (!$progress->quiz_passed_at) {
                    $progress->quiz_passed_at = now();
                    
                    // Cek Video Progress, jika sudah, maka complete lesson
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