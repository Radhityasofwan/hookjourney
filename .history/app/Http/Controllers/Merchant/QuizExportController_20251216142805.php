<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class QuizExportController extends Controller
{
    public function downloadTemplate()
    {
        // 1. Buat Spreadsheet Baru
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Soal');

        // 2. Definisi Header (Baris 1)
        $headers = [
            'Pertanyaan', 
            'Tipe Soal', 
            'Kunci Jawaban', 
            'Bobot', 
            'Opsi A', 
            'Opsi B', 
            'Opsi C', 
            'Opsi D', 
            'Opsi E'
        ];

        // Tulis Header ke Cell A1
        $sheet->fromArray($headers, NULL, 'A1');

        // 3. Styling Header (Bold, Warna Background, Center Alignment)
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'], // Warna Indigo/Primary
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
        $sheet->getRowDimension('1')->setRowHeight(30); // Tinggi baris header

        // 4. Atur Lebar Kolom (Agar rapi & siap pakai)
        $sheet->getColumnDimension('A')->setWidth(60); // Pertanyaan (Lebar)
        $sheet->getColumnDimension('B')->setWidth(25); // Tipe Soal
        $sheet->getColumnDimension('C')->setWidth(20); // Kunci
        $sheet->getColumnDimension('D')->setWidth(10); // Bobot
        $sheet->getColumnDimension('E')->setWidth(30); // Opsi A
        $sheet->getColumnDimension('F')->setWidth(30); // Opsi B
        $sheet->getColumnDimension('G')->setWidth(30); // Opsi C
        $sheet->getColumnDimension('H')->setWidth(30); // Opsi D
        $sheet->getColumnDimension('I')->setWidth(30); // Opsi E

        // 5. Tambahkan Data Contoh (Samples)
        $samples = [
            [
                'Ibukota Indonesia?', 
                'Pilihan Ganda', 
                'B', 
                1, 
                'Bandung', 'Jakarta', 'Surabaya', 'Medan', ''
            ],
            [
                'Minuman sehat?', 
                'Banyak Jawaban', 
                'A, C', 
                1, 
                'Air Putih', 'Soda', 'Jus Buah', 'Alkohol', ''
            ],
            [
                'Bumi itu bulat?', 
                'Benar Salah', 
                'Benar', 
                1, 
                '', '', '', '', '' // Opsi kosong untuk Benar/Salah (auto generate by system)
            ],
            [
                'Presiden pertama RI?', 
                'Isian', 
                'Soekarno', 
                1, 
                '', '', '', '', '' // Opsi kosong untuk Isian
            ],
        ];

        // Tulis data mulai dari baris 2
        $sheet->fromArray($samples, NULL, 'A2');

        // 6. Tambahkan Petunjuk/Dropdown (Data Validation) untuk kolom Tipe Soal
        // Agar user tidak salah ketik
        for ($i = 2; $i <= 100; $i++) { // Terapkan ke 100 baris pertama
            $validation = $sheet->getCell("B$i")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $validation->setAllowBlank(false);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1('"Pilihan Ganda,Banyak Jawaban,Benar Salah,Isian"');
        }

        // 7. Generate File & Download
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, 'template_soal_quiz.xlsx');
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