<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;

// PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ChatbotImportController extends Controller
{
    /**
     * Download template XLSX yang rapi & sederhana (2 kolom).
     * A: Pertanyaan Kunci
     * B: Variasi Jawaban (pisahkan pakai ||)
     */
    public function downloadTemplate(Merchant $merchant)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Chatbot KB');

        // Header
        $sheet->setCellValue('A1', 'Pertanyaan Kunci');
        $sheet->setCellValue('B1', 'Variasi Jawaban (pisahkan dengan ||)');

        // Styling header
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getStyle('A1:B1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEEEEEE');

        // Column widths + wrap
        $sheet->getColumnDimension('A')->setWidth(45);
        $sheet->getColumnDimension('B')->setWidth(90);
        $sheet->getStyle('B:B')->getAlignment()->setWrapText(true);

        // Freeze header row
        $sheet->freezePane('A2');

        // Contoh data
        $sheet->setCellValue('A2', 'Arabika vs Robusta bedanya apa?');
        $sheet->setCellValue('B2', 'Arabika biasanya lebih wangi & acidity terasa || Robusta lebih bold, pahit kuat || Robusta umumnya kafeinnya lebih tinggi');

        $sheet->setCellValue('A3', 'Roast level itu apa?');
        $sheet->setCellValue('B3', 'Light roast: lebih bright & fruity || Medium: balance & manis || Dark: lebih smoky & pahit dominan');

        $sheet->setCellValue('A4', 'Suhu air seduh ideal berapa?');
        $sheet->setCellValue('B4', 'Umumnya 90–96°C untuk manual brew || Light roast sering cocok 94–96°C || Dark roast sering enak 88–92°C');

        // Save to temp file
        $tmp = tempnam(sys_get_temp_dir(), 'chatbot_kb_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);

        return response()->download($tmp, 'chatbot_kb_template.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Import dari file (csv/txt/xlsx).
     */
    public function importFile(Request $request, Merchant $merchant)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx|max:2048'
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            if ($ext === 'xlsx') {
                $rows = $this->parseXlsx($file->getRealPath());
            } else {
                $data = file_get_contents($file->getRealPath());
                $rows = $this->parseText($data);
            }

            return $this->persistRows($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    /**
     * Import dari input teks/instant paste (format pipe: Pertanyaan|Jawaban1|Jawaban2|...).
     */
    public function importInstant(Request $request, Merchant $merchant)
    {
        $request->validate(['text_data' => 'required|string']);

        try {
            $rows = $this->parseText($request->input('text_data'));
            return $this->persistRows($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    /**
     * Parser XLSX: kolom A=Pertanyaan, B=Variasi Jawaban (dipisah ||)
     */
    private function parseXlsx(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $rows = [];
        foreach ($sheet->getRowIterator() as $row) {
            $r = $row->getRowIndex();

            $q = trim((string) $sheet->getCell("A{$r}")->getValue());
            $a = trim((string) $sheet->getCell("B{$r}")->getValue());

            if ($q === '' && $a === '') continue;

            // Skip header otomatis
            if ($r === 1 && Str::contains(Str::lower($q), 'pertanyaan')) continue;

            // Jawaban dipisah "||"
            $answers = preg_split('/\s*\|\|\s*/', $a, -1, PREG_SPLIT_NO_EMPTY);

            $rows[] = [
                'title' => $q,
                'answers' => $answers,
                'raw' => "XLSX row {$r}",
            ];
        }

        return $rows;
    }

    /**
     * Parser TEXT (CSV/TXT):
     * - Support format lama: Pertanyaan|Jawaban1|Jawaban2|...
     * - Support format 2 kolom CSV: Pertanyaan, "Jawaban1 || Jawaban2 || Jawaban3"
     */
    private function parseText(string $data): array
    {
        $lines = array_map('trim', preg_split("/\r\n|\n|\r/", $data));

        $rows = [];
        foreach ($lines as $idx => $line) {
            if ($line === '') continue;
            if (Str::startsWith($line, '#')) continue;

            // Format lama (pipe)
            if (Str::contains($line, '|')) {
                $cols = array_map('trim', explode('|', $line));
                if (count($cols) < 2) continue;

                $title = trim($cols[0]);
                if ($this->isHeaderRow($title)) continue;

                $answers = array_values(array_filter(array_map('trim', array_slice($cols, 1))));
                $rows[] = [
                    'title' => $title,
                    'answers' => $answers,
                    'raw' => "TXT line " . ($idx + 1),
                ];
                continue;
            }

            // Format CSV 2 kolom (coba comma/semicolon/tab)
            $cols = $this->parseCsvLineSmart($line);
            if (count($cols) < 2) continue;

            $title = trim((string) $cols[0]);
            if ($title === '' || $this->isHeaderRow($title)) continue;

            $answersCell = trim((string) $cols[1]);
            $answers = preg_split('/\s*\|\|\s*/', $answersCell, -1, PREG_SPLIT_NO_EMPTY);

            $rows[] = [
                'title' => $title,
                'answers' => $answers,
                'raw' => "CSV line " . ($idx + 1),
            ];
        }

        return $rows;
    }

    private function parseCsvLineSmart(string $line): array
    {
        // comma
        $cols = str_getcsv($line, ',');
        if (count($cols) >= 2) return $cols;

        // semicolon (sering dipakai Excel lokal)
        $cols = str_getcsv($line, ';');
        if (count($cols) >= 2) return $cols;

        // tab
        $cols = str_getcsv($line, "\t");
        return $cols;
    }

    private function isHeaderRow(string $title): bool
    {
        $t = Str::lower(trim($title));
        return $t === 'pertanyaan kunci' || $t === 'pertanyaan' || $t === 'question';
    }

    /**
     * Simpan ke DB (updateOrCreate), dengan validasi minimum:
     * - title wajib
     * - minimal 1 jawaban
     */
    private function persistRows(Merchant $merchant, array $rows)
    {
        $importedCount = 0;
        $failedCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $title = trim((string) ($row['title'] ?? ''));
                $answers = $row['answers'] ?? [];

                if ($title === '') {
                    $failedCount++;
                    $errors[] = "Baris tidak valid ({$row['raw']}): Pertanyaan kosong.";
                    continue;
                }

                $answers = array_values(array_filter(array_map('trim', (array) $answers)));
                if (count($answers) < 1) {
                    $failedCount++;
                    $errors[] = "Baris '{$title}' gagal ({$row['raw']}): minimal 1 jawaban.";
                    continue;
                }

                $answerVariations = array_map(fn($a) => ['answer' => $a], $answers);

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
            $message .= " ⚠️ Ada {$failedCount} baris yang gagal. Contoh error: " . ($errors[0] ?? '-');
        }

        return back()->with('success', $message);
    }
}
