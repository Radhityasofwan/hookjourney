<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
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
    /**
     * Tampilkan halaman quiz.
     */
    public function show(Request $request, Merchant $merchant, Lesson $lesson)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        abort_if((int) $lesson->merchant_id !== (int) $merchant->id, 404);

        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        abort_if(!$membership->hasFeature('quiz'), 403, 'Fitur kuis tidak tersedia di paket Anda.');

        // [FIX] Tambahkan pengecekan is_active
        $quiz = Quiz::with(['questions.options'])
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->where('is_active', true) // <-- Wajib Aktif
            ->firstOrFail();

        $payload = [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passing_score' => $quiz->passing_score,
            ],
            // Ambil data soal dan opsi tanpa kunci jawaban
            'questions' => $quiz->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'type' => $q->type ?? 'single_choice',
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

        abort_if(!$membership->hasFeature('quiz'), 403);

        $quiz = Quiz::with(['questions.options'])
            ->where('merchant_id', $merchant->id)
            ->where('lesson_id', $lesson->id)
            ->where('is_active', true) 
            ->firstOrFail();

        $data = $request->validate(['answers' => ['required', 'array']]);

        $userAnswers = $data['answers'];
        $correctCount = 0;
        $totalQuestions = $quiz->questions->count();

        // --- Perhitungan Skor (Tidak Berubah) ---
        foreach ($quiz->questions as $q) {
            $uAns = $userAnswers[$q->id] ?? null;
            $qType = $q->type ?? 'single_choice';
            
            if (in_array($qType, ['single_choice', 'boolean'])) {
                $correctOpt = $q->options->where('is_correct', true)->first();
                // [FIX] Menggunakan == alih-alih === untuk perbandingan ID integer/string
                if ($correctOpt && (string)$uAns === (string)$correctOpt->id) { 
                    $correctCount++;
                }
            }
            elseif ($qType === 'multiple_choice') {
                if (is_array($uAns)) {
                    $correctIds = $q->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (string)$id)->all();
                    $submittedIds = array_map('strval', $uAns);
                    
                    // Sorting and comparing string representations of IDs
                    sort($correctIds); 
                    sort($submittedIds);
                    
                    if ($correctIds === $submittedIds) {
                        $correctCount++;
                    }
                }
            }
            elseif ($qType === 'short_answer') {
                if (is_string($uAns)) {
                    $uText = mb_strtolower(trim($uAns));
                    $isMatch = $q->options->contains(fn ($opt) => mb_strtolower(trim($opt->label)) === $uText);
                    if ($isMatch) $correctCount++;
                }
            }
        }
        // --- Akhir Perhitungan Skor ---

        $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
        $isPassed = $score >= $quiz->passing_score;

        $courseCompleted = false;

        DB::transaction(function () use ($merchant, $lesson, $quiz, $user, $score, $isPassed, $userAnswers, &$courseCompleted) {
            
            $lastAttempt = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->max('attempt_no');
            
            QuizAttempt::create([
                'merchant_id' => $merchant->id,
                'quiz_id' => $quiz->id,
                'lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'score' => $score,
                'is_passed' => $isPassed,
                'answers' => json_encode($userAnswers),
                'attempt_no' => ($lastAttempt ?? 0) + 1,
            ]);

            if ($isPassed) {
                $progress = LessonProgress::firstOrCreate(
                    ['merchant_id' => $merchant->id, 'user_id' => $user->id, 'lesson_id' => $lesson->id]
                );
                
                if (!$progress->quiz_passed_at) {
                    $progress->quiz_passed_at = now();
                }

                $videoRequirementMet = !$lesson->require_watch_full || $progress->video_completed_at;

                if ($videoRequirementMet) {
                    if (!$progress->completed_at) {
                        $progress->completed_at = now();
                    }
                }
                
                $progress->save();

                // ------------------------------------------
                // [NEW LOGIC] Cek apakah Course sudah 100% selesai
                // ------------------------------------------
                $lesson->load('module.course');
                $course = $lesson->module->course;
                
                $totalLessons = $course->lessons->where('is_published', true)->count();
                
                $completedCount = LessonProgress::where('user_id', $user->id)
                    ->whereIn('lesson_id', $course->lessons()->pluck('lessons.id'))
                    ->whereNotNull('completed_at')
                    ->count();

                if ($totalLessons > 0 && $completedCount === $totalLessons) {
                    $courseCompleted = true; // Set flag
                }
                // ------------------------------------------
            }
        });

        return response()->json([
            'score' => $score,
            'is_passed' => $isPassed,
            'passing_score' => $quiz->passing_score,
            'course_completed' => $courseCompleted, // Kirim flag khusus
        ]);
    }
}