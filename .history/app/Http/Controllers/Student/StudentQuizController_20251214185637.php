<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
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

        // 1. Security & Gating Check
        /** @var Membership $membership */
        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // Cek apakah paket user mengizinkan akses kuis
        abort_if(! $membership->hasFeature('quiz.attempt'), 403, 'Fitur kuis tidak tersedia di paket Anda.');

        // 2. Load Quiz
        $quiz = Quiz::query()
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        abort_if(! $quiz, 404);

        // Load questions + options
        $questions = QuizQuestion::query()
            ->where('merchant_id', $merchant->id)
            ->where('quiz_id', $quiz->id)
            ->orderBy('sort_order')
            ->get();

        $options = QuizOption::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('question_id', $questions->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('question_id');

        $payload = [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passing_score' => (int) $quiz->passing_score,
                'lesson_id' => $lesson->id,
            ],
            'questions' => $questions->map(function ($q) use ($options) {
                return [
                    'id' => $q->id,
                    'question' => $q->question,
                    'options' => collect($options->get($q->id, []))->map(function ($opt) {
                        // penting: JANGAN expose is_correct
                        return [
                            'id' => $opt->id,
                            'label' => $opt->label,
                        ];
                    })->values(),
                ];
            })->values(),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('student.quiz.show', [
            'merchant' => $merchant,
            'lesson' => $lesson,
            'payload' => $payload,
        ]);
    }

    public function submit(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();

        abort_unless($user, 401);
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        // 1. Security & Gating Check
        /** @var Membership $membership */
        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        abort_if(! $membership->hasFeature('quiz.attempt'), 403, 'Fitur kuis tidak tersedia di paket Anda.');

        // 2. Load Quiz
        $quiz = Quiz::query()
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        abort_if(! $quiz, 404);

        $data = $request->validate([
            // format: answers[QUESTION_ID] = OPTION_ID
            'answers' => ['required', 'array', 'min:1'],
        ]);

        $questionIds = array_map('intval', array_keys($data['answers']));
        $selectedOptionIds = array_map('intval', array_values($data['answers']));

        // Ambil questions valid milik quiz ini
        $validQuestions = QuizQuestion::query()
            ->where('merchant_id', $merchant->id)
            ->where('quiz_id', $quiz->id)
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        // Ambil opsi valid (harus milik question yg valid)
        $validOptions = QuizOption::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('id', $selectedOptionIds)
            ->get()
            ->keyBy('id');

        // Validasi: semua jawaban harus mengarah ke question yg valid dan option yg valid & match question
        foreach ($data['answers'] as $qid => $oid) {
            $qid = (int) $qid;
            $oid = (int) $oid;

            abort_if(! $validQuestions->has($qid), 422, 'Pertanyaan tidak valid.');
            abort_if(! $validOptions->has($oid), 422, 'Opsi jawaban tidak valid.');

            $opt = $validOptions->get($oid);
            abort_if((int) $opt->question_id !== $qid, 422, 'Jawaban tidak sesuai pertanyaan.');
        }

        // Hitung skor
        $total = max(1, $validQuestions->count());
        $correct = 0;

        foreach ($data['answers'] as $qid => $oid) {
            $opt = $validOptions->get((int) $oid);
            if ((int) $opt->is_correct === 1) {
                $correct++;
            }
        }

        $score = (int) floor(($correct / $total) * 100);
        $passed = $score >= (int) $quiz->passing_score;

        DB::transaction(function () use ($merchant, $lesson, $quiz, $user, $score, $passed, $data) {
            // Simpan attempt
            QuizAttempt::create([
                'merchant_id' => $merchant->id,
                'quiz_id' => $quiz->id,
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'score' => $score,
                'is_passed' => $passed ? 1 : 0,
                'answers' => json_encode($data['answers']),
            ]);

            // Update progress
            $progress = LessonProgress::firstOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                []
            );

            if ($passed && ! $progress->quiz_passed_at) {
                $progress->quiz_passed_at = now();
            }

            // Kalau video sudah selesai dan quiz requirement terpenuhi → mark completed
            if ($progress->video_completed_at && (!$lesson->require_quiz_pass || $progress->quiz_passed_at)) {
                $progress->completed_at = $progress->completed_at ?? now();
            }

            $progress->save();
        });

        $result = [
            'score' => $score,
            'is_passed' => (bool) $passed,
            'passing_score' => (int) $quiz->passing_score,
        ];

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('quiz_result', $result);
    }
}