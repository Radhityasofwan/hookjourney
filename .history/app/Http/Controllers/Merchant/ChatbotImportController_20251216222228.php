<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

// PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ChatbotImportController extends Controller
{
    public function downloadTemplate(Request $request)
    {
        $merchant = $this->resolveMerchant($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Chatbot KB');

        // Header: stabil & gampang untuk merchant (A pertanyaan, B.. variasi)
        $sheet->setCellValue('A1', 'Pertanyaan Kunci');
        $sheet->setCellValue('B1', 'Jawaban 1');
        $sheet->setCellValue('C1', 'Jawaban 2');
        $sheet->setCellValue('D1', 'Jawaban 3');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEEEEEE');

        $sheet->getColumnDimension('A')->setWidth(45);
        foreach (['B','C','D'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(55);
        }
        $sheet->getStyle('B:D')->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');

        // Contoh data
        $sheet->setCellValue('A2', 'Kapan Jam Operasional?');
        $sheet->setCellValue('B2', 'Kami buka Senin–Jumat pukul 09:00–17:00 WIB.');
        $sheet->setCellValue('C2', 'Jam layanan weekday 09.00–17.00 WIB.');
        $sheet->setCellValue('D2', 'Support tersedia pada jam kerja.');

        $sheet->setCellValue('A3', 'Apakah bisa bayar pakai QRIS?');
        $sheet->setCellValue('B3', 'Bisa, silakan scan QRIS di kasir.');
        $sheet->setCellValue('C3', 'Ya, pembayaran QRIS tersedia.');
        $sheet->setCellValue('D3', 'Bisa, pilih QRIS lalu scan untuk bayar.');

        $tmp = tempnam(sys_get_temp_dir(), 'chatbot_kb_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);

        $filename = 'chatbot_kb_template_' . $merchant->id . '.xlsx';
        return response()->download($tmp, $filename)->deleteFileAfterSend(true);
    }

    public function importFile(Request $request)
    {
        $merchant = $this->resolveMerchant($request);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx|max:2048',
        ]);

        if (!Schema::hasColumn('chatbot_kb_items', 'answer_variations')) {
            return back()->with('error', "Kolom 'answer_variations' belum ada. Jalankan migration terlebih dulu.");
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            $rows = ($ext === 'xlsx')
                ? $this->parseXlsxMultiColumns($file->getRealPath())
                : $this->parseTextStable(file_get_contents($file->getRealPath()));

            return $this->persistRows($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    public function importInstant(Request $request)
    {
        $merchant = $this->resolveMerchant($request);

        $request->validate(['text_data' => 'required|string']);

        if (!Schema::hasColumn('chatbot_kb_items', 'answer_variations')) {
            return back()->with('error', "Kolom 'answer_variations' belum ada. Jalankan migration terlebih dulu.");
        }

        try {
            $rows = $this->parseTextStable($request->input('text_data'));
            return $this->persistRows($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    private function resolveMerchant(Request $request): Merchant
    {
        $merchantId = $request->input('merchant_id') ?? $request->user()?->merchant_id;

        if (!$merchantId) {
            throw ValidationException::withMessages([
                'merchant_id' => ['Merchant ID tidak ditemukan. (Kirim merchant_id atau pastikan user login punya merchant_id)'],
            ]);
        }

        $merchant = Merchant::query()->find($merchantId);
        if (!$merchant) {
            throw ValidationException::withMessages([
                'merchant_id' => ['Merchant ID tidak valid / tidak ada di database.'],
            ]);
        }

        return $merchant;
    }

    /**
     * XLSX parser:
     * A = pertanyaan
     * B..(kolom terakhir) = jawaban (ambil semua yg terisi)
     */
    private function parseXlsxMultiColumns(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $r = $row->getRowIndex();

            $title = trim((string) $sheet->getCell("A{$r}")->getValue());

            // skip header
            if ($r === 1 && Str::contains(Str::lower($title), 'pertanyaan')) continue;
            if ($title === '') continue;

            $answers = [];

            // ambil semua kolom B..last sebagai variasi jawaban
            for ($col = 2; $col <= $highestColumnIndex; $col++) {
                $val = trim((string) $sheet->getCellByColumnAndRow($col, $r)->getValue());
                if ($val !== '') $answers[] = $val;
            }

            // support juga jika merchant pakai 2 kolom dan menulis "a || b || c" di kolom B
            if (count($answers) === 1 && Str::contains($answers[0], '||')) {
                $answers = preg_split('/\s*\|\|\s*/', $answers[0], -1, PREG_SPLIT_NO_EMPTY);
            }

            if (count($answers) < 1) continue;

            $rows[] = [
                'title' => $title,
                'answers' => $answers,
                'raw' => "XLSX row {$r}",
            ];
        }

        return $rows;
    }

    /**
     * TXT parser stabil:
     * - Pipe: Pertanyaan|Jawaban1|Jawaban2|...
     * - TAB 2 kolom: Pertanyaan \t Jawaban1 || Jawaban2 || Jawaban3
     */
    private function parseTextStable(string $data): array
    {
        $lines = array_map('trim', preg_split("/\r\n|\n|\r/", $data));
        $rows = [];

        foreach ($lines as $idx => $line) {
            if ($line === '' || Str::startsWith($line, '#')) continue;

            $lower = Str::lower($line);
            if (Str::startsWith($line, '---') || Str::contains($lower, 'panduan') || Str::contains($lower, 'kolom a')) {
                continue;
            }

            // pipe format
            if (Str::contains($line, '|')) {
                $cols = array_map('trim', explode('|', $line));
                if (count($cols) < 2) continue;

                $title = trim($cols[0]);
                if ($title === '' || $this->isHeaderRow($title)) continue;

                $answers = array_values(array_filter(array_map('trim', array_slice($cols, 1))));
                if (count($answers) < 1) continue;

                $rows[] = [
                    'title' => $title,
                    'answers' => $answers,
                    'raw' => "TXT line " . ($idx + 1),
                ];
                continue;
            }

            // TAB 2 kolom
            if (Str::contains($line, "\t")) {
                [$title, $answersCell] = array_pad(explode("\t", $line, 2), 2, '');
                $title = trim($title);
                $answersCell = trim($answersCell);

                if ($title === '' || $answersCell === '' || $this->isHeaderRow($title)) continue;

                $answers = preg_split('/\s*\|\|\s*/', $answersCell, -1, PREG_SPLIT_NO_EMPTY);
                if (count($answers) < 1) continue;

                $rows[] = [
                    'title' => $title,
                    'answers' => $answers,
                    'raw' => "TAB line " . ($idx + 1),
                ];
            }
        }

        return $rows;
    }

    private function isHeaderRow(string $title): bool
    {
        $t = Str::lower(trim($title));
        return $t === 'pertanyaan kunci' || $t === 'pertanyaan' || $t === 'question';
    }

    private function persistRows(Merchant $merchant, array $rows)
    {
        $imported = 0;
        $failed = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $title = trim((string) ($row['title'] ?? ''));
                $answers = array_values(array_filter(array_map('trim', (array) ($row['answers'] ?? []))));

                if ($title === '') {
                    $failed++;
                    $errors[] = "Baris invalid ({$row['raw']}): pertanyaan kosong.";
                    continue;
                }
                if (count($answers) < 1) {
                    $failed++;
                    $errors[] = "Baris '{$title}' invalid ({$row['raw']}): minimal 1 jawaban.";
                    continue;
                }

                $answerVariations = array_map(fn ($a) => ['answer' => $a], $answers);

                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => $title],
                    ['answer_variations' => $answerVariations]
                );

                $imported++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Impor gagal total karena error database: ' . $e->getMessage());
        }

        $msg = "✅ Impor berhasil! {$imported} item KB dibuat/diupdate.";
        if ($failed > 0) {
            $msg .= " ⚠️ {$failed} baris gagal. Contoh: " . ($errors[0] ?? '-');
        }

        return back()->with('success', $msg);
    }
}
