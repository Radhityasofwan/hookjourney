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
    public function downloadTemplate(Request $request)
    {
        $type = $request->input('type', 'all');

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

        // 3. Styling Header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
        $sheet->getRowDimension('1')->setRowHeight(30);

        // 4. Atur Lebar Kolom
        $sheet->getColumnDimension('A')->setWidth(60); 
        $sheet->getColumnDimension('B')->setWidth(25); 
        $sheet->getColumnDimension('C')->setWidth(20); 
        $sheet->getColumnDimension('D')->setWidth(10); 
        $sheet->getColumnDimension('E')->setWidth(30); 
        $sheet->getColumnDimension('F')->setWidth(30); 
        $sheet->getColumnDimension('G')->setWidth(30); 
        $sheet->getColumnDimension('H')->setWidth(30); 
        $sheet->getColumnDimension('I')->setWidth(30); 

        // 5. Tentukan Sampel Data & Validasi Berdasarkan Tipe
        $samples = [];
        $validationFormula = '"Pilihan Ganda,Banyak Jawaban,Benar Salah,Isian"';

        switch ($type) {
            case 'single_choice':
                $samples = [[
                    'Ibukota Indonesia?', 'Pilihan Ganda', 'B', 1, 'Bandung', 'Jakarta', 'Surabaya', 'Medan', ''
                ]];
                $validationFormula = '"Pilihan Ganda"';
                break;

            case 'multiple_choice':
                $samples = [[
                    'Minuman sehat?', 'Banyak Jawaban', 'A, C', 1, 'Air Putih', 'Soda', 'Jus Buah', 'Alkohol', ''
                ]];
                $validationFormula = '"Banyak Jawaban"';
                break;

            case 'boolean':
                $samples = [[
                    'Bumi itu bulat?', 'Benar Salah', 'Benar', 1, '', '', '', '', ''
                ]];
                $validationFormula = '"Benar Salah"';
                break;

            case 'short_answer':
                $samples = [[
                    'Presiden pertama RI?', 'Isian', 'Soekarno', 1, '', '', '', '', ''
                ]];
                $validationFormula = '"Isian"';
                break;

            default: // All / Mixed
                $samples = [
                    ['Ibukota Indonesia?', 'Pilihan Ganda', 'B', 1, 'Bandung', 'Jakarta', 'Surabaya', 'Medan', ''],
                    ['Minuman sehat?', 'Banyak Jawaban', 'A, C', 1, 'Air Putih', 'Soda', 'Jus Buah', 'Alkohol', ''],
                    ['Bumi itu bulat?', 'Benar Salah', 'Benar', 1, '', '', '', '', ''],
                    ['Presiden pertama RI?', 'Isian', 'Soekarno', 1, '', '', '', '', ''],
                ];
                break;
        }

        // Tulis data sample
        $sheet->fromArray($samples, NULL, 'A2');

        // 6. Data Validation (Dropdown Tipe Soal)
        for ($i = 2; $i <= 100; $i++) {
            $validation = $sheet->getCell("B$i")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $validation->setAllowBlank(false);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1($validationFormula);
        }

        // 7. Generate File
        $writer = new Xlsx($spreadsheet);
        $fileName = ($type === 'all') ? 'template_soal_quiz.xlsx' : "template_{$type}.xlsx";
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName);
    }

    public function exportPdfQuestions(Quiz $quiz)
    {
        $pdf = Pdf::loadView('pdf.quiz-questions', ['quiz' => $quiz]);
        return $pdf->stream("Quiz-{$quiz->id}-Questions.pdf");
    }

    public function exportPdfAnswers(Quiz $quiz)
    {
        $pdf = Pdf::loadView('pdf.quiz-answers', ['quiz' => $quiz]);
        return $pdf->stream("Quiz-{$quiz->id}-Key.pdf");
    }
}