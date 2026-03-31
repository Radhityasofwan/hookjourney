<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class QuizExportController extends Controller
{
    public function downloadTemplate()
    {
        // Simple CSV Template
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="quiz_template.csv"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            // Header
            fputcsv($file, ['Question', 'Type (single_choice/boolean)', 'Option A', 'Option B', 'Option C', 'Option D', 'Answer (A/B/C/D/True/False)', 'Weight']);
            // Sample 1
            fputcsv($file, ['Ibukota Indonesia?', 'single_choice', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', 'B', '1']);
            // Sample 2
            fputcsv($file, ['Bumi itu datar?', 'boolean', '', '', '', '', 'False', '1']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdfQuestions(Quiz $quiz)
    {
        // Pastikan merchant pemiliknya
        // abort_if($quiz->merchant_id !== auth()->user()->merchant_id, 403);

        $pdf = Pdf::loadView('pdf.quiz-questions', ['quiz' => $quiz]);
        return $pdf->stream("Quiz-{$quiz->id}-Questions.pdf");
    }

    public function exportPdfAnswers(Quiz $quiz)
    {
        $pdf = Pdf::loadView('pdf.quiz-answers', ['quiz' => $quiz]);
        return $pdf->stream("Quiz-{$quiz->id}-Key.pdf");
    }
}