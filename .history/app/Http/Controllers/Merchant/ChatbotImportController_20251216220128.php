<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        // Header sesuai Excel multi-kolom (stabil)
        $sheet->setCellValue('A1', 'Pertanyaan Kunci');
        $sheet->setCellValue('B1', 'Jawaban 1');
        $sheet->setCellValue('C1', 'Jawaban 2');
        $sheet->setCellValue('D1', 'Jawaban 3');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEEEEEE');

        $sheet->getColumnDimension('A')->setWidth(45);
        $sheet->getColumnDimension('B')->setWidth(55);
        $sheet->getColumnDimension('C')->setWidth(55);
        $sheet->getColumnDimension('D')->setWidth(55);
        $sheet->getStyle('B:D')->getAlignment()->setWrapText(true);

        $sheet->freezePane('A2');

        // Contoh data
        $sheet->setCellValue('A2', 'Kapan Jam Operasional?');
        $sheet->setCellValue('B2', 'Kami buka Senin–Jumat pukul 09:00–17:00 WIB.');
        $sheet->setCellValue('C2', 'Jam layanan aktif di hari kerja 09.00–17.00 WIB.');
        $sheet->setCellValue('D2', 'Support tersedia pada jam kerja (weekday).');

        $sheet->setCellValue('A3', 'Cara Mengajukan Refund?');
        $sheet->setCellValue('B3', 'Mohon maaf, semua transaksi bersifat final dan tidak dapat direfund.');
        $sheet->setCellValue('C3', 'Refund tidak tersedia untuk pembelian yang sudah diproses.');
        $sheet->setCellValue('D3', 'Semua pembayaran bersifat final (final sale).');

        $tmp = tempnam(sys_get_temp_dir(), 'chatbot_kb_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);

        $filename = 'chatbot_kb_template_' . ($merchant->id ?? 'merchant') . '.xlsx';
        return response()->download($tmp, $filename)->deleteFileAfterSend(true);
    }

    public function importFile(Request $request)
    {
        $merchant = $this->resolveMerchant($request);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx|max:2048',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            $rows = ($ext === 'xlsx')
                ? $this->parseXlsxMultiColumns($file->getRealPath())
                : $this->parseTextStable(file_get_contents($file->getRealPath()));

            return $this->persistRowsAdaptive($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    public function importInstant(Request $request)
    {
        $merchant = $this->resolveMerchant($request);

        $request->validate([
            'text_data' => 'required|string',
        ]);

        try {
            $rows = $this->parseTextStable($request->input('text_data'));
            return $this->persistRowsAdaptive($merchant, $rows);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: ' . $e->getMessage());
        }
    }

    /**
     * Resolve merchant dari:
     * 1) request('merchant_id') (opsional)
     * 2) auth()->user()->merchant_id (default)
     */
    private function resolveMerchant(Request $request): Merchant
    {
        $merchantId = $request->input('merchant_id');

        if (!$merchantId) {
            $user = $request->user();
            $merchantId = $user?->merchant_id;
        }

        if (!$merchantId) {
            throw ValidationException::withMessages([
                'merchant_id' => ['Merchant ID tidak ditemukan. Pastikan user login punya merchant_id atau kirim merchant_id di request.'],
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
     * XLSX parser: A=Pertanyaan, B..Z = jawaban (ambil semua kolom jawaban yang terisi).
     * Stabil untuk template Excel kamu (multi kolom).
     */
    private function parseXlsxMultiColumns(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $highestColumn = $sheet->getHighestColumn(); // e.g. 'D'
        $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);

        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $r = $row->getRowIndex();

            $title = trim((string) $sheet->getCell("A{$r}")->getValue());
            if ($title === '' && $r === 1) continue;

            // Skip header & baris panduan
            $lowerTitle = Str::lower($title);
            if ($r === 1 && Str::contains($lowerTitle, 'pertanyaan')) continue;
            if (Str::startsWith(trim($title), '---') || Str::contains($lowerTitle, 'panduan') || Str::contains($lowerTitle, 'kolom a')) {
                continue;
            }

            if ($title === '') continue;

            $answers = [];
            for ($col = 2; $col <= $highestColumnIndex; $col++) { // mulai dari kolom B
                $cellVal = trim((string) $sheet->getCellByColumnAndRow($col, $r)->getValue());
                if ($cellVal !== '') $answers[] = $cellVal;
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
     * Support:
     * - Pipe: Pertanyaan|Jawaban1|Jawaban2|...
     * - TAB 2 kolom: Pertanyaan \t Jawaban1 || Jawaban2 || Jawaban3
     */
    private function parseTextStable(string $data): array
    {
        $lines = array_map('trim', preg_split("/\r\n|\n|\r/", $data));

        $rows = [];

        foreach ($lines as $idx => $line) {
            if ($line === '') continue;

            $lower = Str::lower($line);

            // Skip komentar/panduan
            if (Str::startsWith($line, '#')) continue;
            if (Str::startsWith($line, '---') || Str::contains($lower, 'panduan') || Str::contains($lower, 'kolom a')) continue;

            // Format pipe (lama)
            if (Str::contains($line, '|')) {
                $cols = array_map('trim', explode('|', $line));
                if (count($cols) < 2) continue;

                $title = trim($cols[0]);
                if ($title === '') continue;

                $answers = array_values(array_filter(array_map('trim', array_slice($cols, 1))));
                if (count($answers) < 1) continue;

                $rows[] = [
                    'title' => $title,
                    'answers' => $answers,
                    'raw' => "TXT line " . ($idx + 1),
                ];
                continue;
            }

            // Format TAB 2 kolom
            if (Str::contains($line, "\t")) {
                $cols = explode("\t", $line, 2);
                $title = trim($cols[0] ?? '');
                $answersCell = trim($cols[1] ?? '');

                if ($title === '' || $answersCell === '') continue;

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

    /**
     * Persist adaptif: tidak error walau kolom answer_variations tidak ada.
     */
    private function persistRowsAdaptive(Merchant $merchant, array $rows)
    {
        $importedCount = 0;
        $failedCount = 0;
        $errors = [];

        $table = 'chatbot_kb_items';

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $title = trim((string) ($row['title'] ?? ''));
                $answers = array_values(array_filter(array_map('trim', (array) ($row['answers'] ?? []))));

                if ($title === '' || count($answers) < 1) {
                    $failedCount++;
                    $errors[] = "Baris tidak valid ({$row['raw']}): pertanyaan/jawaban kosong.";
                    continue;
                }

                $update = [];

                // (1) Kalau kolom modern ada (JSON variations)
                if (Schema::hasColumn($table, 'answer_variations')) {
                    $answerVariations = array_map(fn ($a) => ['answer' => $a], $answers);
                    $update['answer_variations'] = $answerVariations;
                } else {
                    // (2) Fallback aman untuk berbagai tipe kolom:
                    // - answers: simpan JSON string (aman untuk TEXT maupun JSON column)
                    // - answer: simpan jawaban pertama
                    // - content/response: simpan text gabungan
                    $answersJson = json_encode($answers, JSON_UNESCAPED_UNICODE);
                    $answersText = implode("\n", array_map(fn ($a) => "- {$a}", $answers));

                    if (Schema::hasColumn($table, 'answers')) {
                        $update['answers'] = $answersJson;
                    }
                    if (Schema::hasColumn($table, 'answer')) {
                        $update['answer'] = $answers[0];
                    }
                    if (Schema::hasColumn($table, 'content')) {
                        $update['content'] = $answersText;
                    }
                    if (Schema::hasColumn($table, 'response')) {
                        $update['response'] = $answersText;
                    }
                }

                // Tetap buat/update record walau update kosong (minimal title tersimpan)
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => $title],
                    $update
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
            $message .= " ⚠️ Ada {$failedCount} baris gagal. Contoh: " . ($errors[0] ?? '-');
        }

        return back()->with('success', $message);
    }
}
