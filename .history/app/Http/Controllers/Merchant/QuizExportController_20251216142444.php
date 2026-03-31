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
            
            // Header Baru (Lebih Rapi & User Friendly)
            fputcsv($file, [
                'Pertanyaan', 
                'Tipe Soal (Pilihan Ganda / Banyak Jawaban / Benar Salah / Isian)', 
                'Kunci Jawaban (Contoh: A / A,B / Benar / Teks Jawaban)', 
                'Bobot Nilai', 
                'Opsi A', 
                'Opsi B', 
                'Opsi C', 
                'Opsi D', 
                'Opsi E'
            ]);

            // Sample 1: Pilihan Ganda
            fputcsv($file, ['Ibukota Indonesia?', 'Pilihan Ganda', 'B', '1', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', '']);
            
            // Sample 2: Banyak Jawaban (Multiple Choice)
            fputcsv($file, ['Minuman sehat?', 'Banyak Jawaban', 'A,C', '1', 'Air Putih', 'Soda', 'Jus Buah', 'Alkohol', '']);
            
            // Sample 3: Benar/Salah
            fputcsv($file, ['Bumi itu bulat?', 'Benar Salah', 'Benar', '1', '', '', '', '', '']);
            
            // Sample 4: Isian Singkat
            fputcsv($file, ['Presiden pertama RI?', 'Isian', 'Soekarno', '1', '', '', '', '', '']);
            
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