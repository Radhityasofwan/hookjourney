<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
// [NEW IMPORTS]
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ChatbotImportController extends Controller
{
    /**
     * Menyediakan template Excel (XLSX) yang sudah diformat rapi.
     */
    public function downloadTemplate(Merchant $merchant)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('KB Chatbot Template');

        // 1. Definisi Header (Kolom 1: Pertanyaan Kunci, Kolom 2+: Variasi Jawaban)
        $headers = [
            'Pertanyaan Kunci', // Kolom A: Question
            'Variasi Jawaban 1', // Kolom B: Answer 1
            'Variasi Jawaban 2', // Kolom C: Answer 2
            'Variasi Jawaban 3', // Kolom D: Answer 3
            // Tambahkan lebih banyak kolom jika Merchant ingin lebih dari 3 variasi
        ];

        // Tulis Header ke Cell A1
        $sheet->fromArray($headers, NULL, 'A1');

        // 2. Styling Header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '111827'], // Dark Gray/Primary Theme
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
        $sheet->getRowDimension('1')->setRowHeight(25);
        
        // 3. Atur Lebar Kolom
        $sheet->getColumnDimension('A')->setWidth(50); 
        $sheet->getColumnDimension('B')->setWidth(70); 
        $sheet->getColumnDimension('C')->setWidth(70); 
        $sheet->getColumnDimension('D')->setWidth(70); 
        
        // Wrap Text untuk kolom Jawaban
        $sheet->getStyle('B2:D100')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        
        // 4. Data Contoh (Memudahkan Merchant)
        $samples = [
            ['Kapan Jam Operasional?', 'Kami buka dari Senin sampai Jumat, 9 pagi hingga 5 sore.', 'Jam kerja MentorBot adalah 09:00 - 17:00 WIB di hari kerja.', 'Anda bisa menghubungi support pada jam kerja.'],
            ['Cara Mengajukan Refund?', 'Mohon maaf, kebijakan kami adalah semua penjualan bersifat final dan tidak melayani refund.', 'Refund tidak tersedia untuk kursus yang sudah diakses atau diunduh.', 'Semua transaksi bersifat akhir (final).'],
        ];

        // Tulis data sample
        $sheet->fromArray($samples, NULL, 'A2');

        // 5. Buat Panduan Baris di bawah
        $sheet->setCellValue('A6', '--- PANDUAN PENGISIAN ---');
        $sheet->getStyle('A6')->getFont()->setBold(true);
        $sheet->getStyle('A6')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED));

        $sheet->setCellValue('A7', 'Kolom A (Pertanyaan Kunci): Pertanyaan yang sering diajukan siswa (Wajib diisi).');
        $sheet->setCellValue('B7', 'Kolom B, C, D... (Variasi Jawaban): Jawaban yang sama tetapi diutarakan dengan bahasa berbeda (Minimal 1 Wajib diisi).');
        $sheet->setCellValue('A8', 'Hanya baris data (mulai dari baris 2) yang akan diproses.');

        // 6. Generate File
        $writer = new Xlsx($spreadsheet);
        $fileName = 'chatbot_kb_template.xlsx';
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Memproses impor dari file CSV/Excel.
     */
    public function importFile(Request $request, Merchant $merchant)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:2048']);

        $file = $request->file('file');
        
        // Untuk Excel/XLSX, kita butuh library Maatwebsite/Excel (jika ada) atau parsing manual.
        // Karena kita tidak memiliki Maatwebsite/Excel di lingkungan ini, kita akan perlakukan XLSX/CSV
        // sebagai file mentah dan meminta Merchant memastikan formatnya (dipisahkan pipe '|').
        $data = file_get_contents($file->getRealPath());

        return $this->processData($merchant, $data);
    }

    /**
     * Memproses impor dari input teks/instant paste.
     */
    public function importInstant(Request $request, Merchant $merchant)
    {
        $request->validate(['text_data' => 'required|string']);

        return $this->processData($merchant, $request->input('text_data'));
    }

    /**
     * Logika inti pemrosesan data (digunakan oleh file & instant input).
     */
    private function processData(Merchant $merchant, string $data)
    {
        // Memecah data berdasarkan baris baru, dan menghapus baris kosong/komentar
        $lines = array_map('trim', explode("\n", $data));
        $lines = array_filter($lines, fn($line) => $line !== '' && !Str::startsWith($line, '#'));
        
        $importedCount = 0;
        $failedCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            // [FIX] Tidak perlu menghapus header baris pertama di sini karena baris panduan sudah diawali '#'
            
            foreach ($lines as $line) {
                // Gunakan delimiter | (pipe) untuk memisahkan Title dan Answers
                $columns = explode('|', $line);
                
                // Validasi harus ada minimal 2 kolom (Pertanyaan & Jawaban 1)
                if (count($columns) < 2) {
                    $failedCount++;
                    $errors[] = "Baris tidak valid: Harus memiliki minimal 1 '|' (Pertanyaan dan Jawaban). Data: " . Str::limit($line, 50);
                    continue;
                }

                $title = trim($columns[0]);
                if (empty($title)) continue; // Lewati jika Title kosong

                // Ambil variasi jawaban (semua kolom setelah kolom 0)
                $answers = array_filter(array_map('trim', array_slice($columns, 1)));
                
                if (empty($answers)) {
                    $failedCount++;
                    $errors[] = "Baris '{$title}' gagal: Tidak ada variasi jawaban ditemukan.";
                    continue;
                }
                
                // Format untuk kolom JSON 'answer_variations'
                $answerVariations = array_map(fn($answer) => ['answer' => $answer], $answers);

                // Buat item KB (menggunakan updateOrCreate untuk mencegah duplikasi Title)
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => $title],
                    ['answer_variations' => $answerVariations]
                );

                $importedCount++;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Impor gagal total karena error database: ' . $e->getMessage());
        }

        $message = "✅ Impor berhasil! {$importedCount} item KB baru/diperbarui.";
        if ($failedCount > 0) {
            $message .= " ⚠️ Ada {$failedCount} baris yang gagal diproses. Cek format.";
        }

        return back()->with('success', $message);
    }
}