<?php

namespace App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;

use App\Filament\Merchant\Resources\ChatbotKbItemResource;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Actions as FormActions;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class ListChatbotKbItems extends ListRecords
{
    protected static string $resource = ChatbotKbItemResource::class;

    public function mount(): void
    {
        parent::mount();

        // ✅ Gate by merchant package feature (locked mode)
        if (! $this->isAiAssistantAdminEnabled()) {
            Notification::make()
                ->title('Fitur terkunci')
                ->body('Upgrade paket anda untuk membuka Chatbot KB & Logs.')
                ->warning()
                ->send();

            // Kembali ke dashboard panel merchant (ubah jika dashboard kamu berbeda)
            $this->redirect(url('/merchant'), navigate: true);
        }
    }

    protected function getHeaderActions(): array
    {
        // Jika feature off, mount() sudah redirect, tapi tetap aman.
        if (! $this->isAiAssistantAdminEnabled()) {
            return [];
        }

        $merchantId = $this->getMerchantId();

        // ✅ Jangan bikin halaman error kalau route belum terdaftar
        $templateUrl = null;
        if (Route::has('merchant.chatbot.kb.template') && $merchantId) {
            $templateUrl = route('merchant.chatbot.kb.template', ['merchant_id' => $merchantId]);
        }

        return [
            Actions\CreateAction::make(),

            Actions\Action::make('importFile')
                ->label('Import (CSV/XLSX)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalWidth('md')
                ->form([
                    Section::make('Panduan')
                        ->description("XLSX: Kolom A=Pertanyaan, Kolom B/C/D...=Variasi Jawaban.\nTXT: Pertanyaan|Jawaban1|Jawaban2|...\nAtau TAB 2 kolom: Pertanyaan <TAB> Jawaban1 || Jawaban2 || Jawaban3")
                        ->schema([
                            FormActions::make([
                                // ✅ Download template: jika route ada -> url, kalau tidak -> notif (anti RouteNotFound)
                                $templateUrl
                                    ? FormAction::make('downloadTemplate')
                                        ->label('Download Template Excel')
                                        ->color('success')
                                        ->icon('heroicon-o-arrow-down-tray')
                                        ->url($templateUrl, true)
                                        ->openUrlInNewTab()
                                    : FormAction::make('downloadTemplate')
                                        ->label('Template belum tersedia')
                                        ->color('gray')
                                        ->icon('heroicon-o-exclamation-triangle')
                                        ->action(function () {
                                            Notification::make()
                                                ->title('Route template belum terdaftar')
                                                ->body("Pastikan route name 'merchant.chatbot.kb.template' sudah ada di web.php.")
                                                ->warning()
                                                ->send();
                                        }),
                            ])->fullWidth()->alignCenter(),

                            FileUpload::make('file')
                                ->label('Pilih File')
                                ->required()
                                ->acceptedFileTypes([
                                    'text/csv',
                                    'text/plain',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'application/vnd.ms-excel',
                                ])
                                ->storeFiles(false)
                                ->helperText('Maksimum 2MB.'),
                        ]),
                ])
                ->action(fn (array $data) => $this->handleImportFile($data)),

            Actions\Action::make('importInstant')
                ->label('Import Instan (Paste TXT)')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('gray')
                ->modalWidth('lg')
                ->form([
                    Textarea::make('text_data')
                        ->label('Paste di sini')
                        ->rows(12)
                        ->required()
                        ->placeholder("Pertanyaan|Jawaban 1|Jawaban 2|Jawaban 3\nPertanyaan lain|Jawaban A|Jawaban B|Jawaban C")
                        ->helperText("1 baris = 1 item. Pisahkan kolom pakai '|'."),
                ])
                ->action(fn (array $data) => $this->handleImportInstant($data)),
        ];
    }

    private function isAiAssistantAdminEnabled(): bool
    {
        $merchantId = $this->getMerchantId();
        if (! $merchantId) return false;

        // ✅ Feature merchant yang dikontrol Super Admin (package)
        return Merchant::find($merchantId)?->featureEnabled('ai_assistant_admin') ?? false;
    }

    protected function getMerchantId(): ?int
    {
        $id = MerchantContext::id();
        if ($id) return (int) $id;

        return auth()->user()?->merchant_id ? (int) auth()->user()->merchant_id : null;
    }

    protected function handleImportInstant(array $data): void
    {
        if (! $this->isAiAssistantAdminEnabled()) {
            Notification::make()->title('Fitur terkunci')->body('Upgrade paket anda.')->warning()->send();
            return;
        }

        $merchant = $this->resolveMerchantModel();
        if (! $merchant) return;

        try {
            $rows = $this->parseTextStable($data['text_data'] ?? '');
            $result = $this->persistRowsAdaptive($merchant->id, $rows);

            $this->notifyResult($result);
            $this->resetTable();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Import gagal')
                ->body(Str::limit($e->getMessage(), 180))
                ->danger()
                ->send();
        }
    }

    protected function handleImportFile(array $data): void
    {
        if (! $this->isAiAssistantAdminEnabled()) {
            Notification::make()->title('Fitur terkunci')->body('Upgrade paket anda.')->warning()->send();
            return;
        }

        $merchant = $this->resolveMerchantModel();
        if (! $merchant) return;

        try {
            $uploaded = $this->normalizeToUploadedFile($data['file'] ?? null);
            if (! $uploaded) {
                Notification::make()->title('File tidak valid')->danger()->send();
                return;
            }

            $ext = strtolower($uploaded->getClientOriginalExtension() ?: '');

            if ($ext === 'xlsx') {
                $rows = $this->parseXlsxMultiColumns($uploaded->getRealPath());
            } else {
                $rows = $this->parseTextStable(file_get_contents($uploaded->getRealPath()));
            }

            $result = $this->persistRowsAdaptive($merchant->id, $rows);

            $this->notifyResult($result);
            $this->resetTable();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Import gagal')
                ->body(Str::limit($e->getMessage(), 180))
                ->danger()
                ->send();
        }
    }

    private function resolveMerchantModel(): ?Merchant
    {
        $merchantId = $this->getMerchantId();
        if (! $merchantId) {
            Notification::make()
                ->title('Merchant ID tidak ditemukan')
                ->body('Pastikan user login punya merchant_id / konteks merchant aktif.')
                ->danger()
                ->send();
            return null;
        }

        $merchant = Merchant::query()->find($merchantId);
        if (! $merchant) {
            Notification::make()
                ->title('Merchant tidak valid')
                ->body('merchant_id tidak ditemukan di database.')
                ->danger()
                ->send();
            return null;
        }

        return $merchant;
    }

    private function normalizeToUploadedFile(mixed $file): ?UploadedFile
    {
        if ($file instanceof UploadedFile) return $file;

        if (is_object($file) && method_exists($file, 'getRealPath')) {
            $realPath = $file->getRealPath();
            $originalName = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'import-file';
            $mime = method_exists($file, 'getMimeType') ? $file->getMimeType() : null;

            if ($realPath && is_file($realPath)) {
                return new UploadedFile($realPath, $originalName, $mime, null, true);
            }
        }

        if (is_string($file) && $file !== '' && is_file($file)) {
            return new UploadedFile($file, basename($file), null, null, true);
        }

        return null;
    }

    private function parseTextStable(string $data): array
    {
        $lines = array_map('trim', preg_split("/\r\n|\n|\r/", $data));
        $rows = [];

        foreach ($lines as $i => $line) {
            if ($line === '' || Str::startsWith($line, '#')) continue;

            $lower = Str::lower($line);
            if (Str::startsWith($line, '---') || Str::contains($lower, 'panduan') || Str::contains($lower, 'kolom a')) {
                continue;
            }

            // pipe
            if (Str::contains($line, '|')) {
                $cols = array_map('trim', explode('|', $line));
                if (count($cols) < 2) continue;

                $title = trim($cols[0]);
                $answers = array_values(array_filter(array_map('trim', array_slice($cols, 1))));
                if ($title === '' || count($answers) < 1) continue;

                $rows[] = ['title' => $title, 'answers' => $answers, 'raw' => "TXT line " . ($i + 1)];
                continue;
            }

            // TAB 2 kolom: Pertanyaan \t a || b || c
            if (Str::contains($line, "\t")) {
                [$title, $answersCell] = array_pad(explode("\t", $line, 2), 2, '');
                $title = trim($title);
                $answersCell = trim($answersCell);
                if ($title === '' || $answersCell === '') continue;

                $answers = preg_split('/\s*\|\|\s*/', $answersCell, -1, PREG_SPLIT_NO_EMPTY);
                if (count($answers) < 1) continue;

                $rows[] = ['title' => $title, 'answers' => $answers, 'raw' => "TAB line " . ($i + 1)];
            }
        }

        return $rows;
    }

    private function parseXlsxMultiColumns(string $path): array
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $r = $row->getRowIndex();
            $title = trim((string) $sheet->getCell("A{$r}")->getValue());

            if ($r === 1 && Str::contains(Str::lower($title), 'pertanyaan')) continue;
            if ($title === '') continue;

            $answers = [];
            for ($col = 2; $col <= $highestColumnIndex; $col++) {
                $val = trim((string) $sheet->getCellByColumnAndRow($col, $r)->getValue());
                if ($val !== '') $answers[] = $val;
            }

            // jika merchant pakai 2 kolom dan isi kolom B pakai "||"
            if (count($answers) === 1 && Str::contains($answers[0], '||')) {
                $answers = preg_split('/\s*\|\|\s*/', $answers[0], -1, PREG_SPLIT_NO_EMPTY);
            }

            if (count($answers) < 1) continue;

            $rows[] = ['title' => $title, 'answers' => $answers, 'raw' => "XLSX row {$r}"];
        }

        return $rows;
    }

    /**
     * Penyimpanan adaptif: isi kolom NOT NULL umum jika kolomnya ada.
     * Ini menghindari "NOT NULL constraint failed".
     */
    private function persistRowsAdaptive(int $merchantId, array $rows): array
    {
        $table = (new ChatbotKbItem())->getTable();

        $imported = 0;
        $failed = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $title = trim((string) ($row['title'] ?? ''));
                $answers = array_values(array_filter(array_map('trim', (array) ($row['answers'] ?? []))));

                if ($title === '' || count($answers) < 1) {
                    $failed++;
                    $errors[] = "Invalid ({$row['raw']}): pertanyaan/jawaban kosong.";
                    continue;
                }

                $dataToUpdate = [];

                // Jawaban variations (utama)
                if (Schema::hasColumn($table, 'answer_variations')) {
                    $dataToUpdate['answer_variations'] = array_map(fn ($a) => ['answer' => $a], $answers);
                }

                // Fallback kolom lain (kalau skema beda)
                if (Schema::hasColumn($table, 'answer')) $dataToUpdate['answer'] = $answers[0];
                if (Schema::hasColumn($table, 'answers')) $dataToUpdate['answers'] = json_encode($answers, JSON_UNESCAPED_UNICODE);
                if (Schema::hasColumn($table, 'content')) $dataToUpdate['content'] = implode("\n", $answers);

                // Isi kolom NOT NULL umum (kalau ada)
                if (Schema::hasColumn($table, 'status') && !isset($dataToUpdate['status'])) $dataToUpdate['status'] = 'active';
                if (Schema::hasColumn($table, 'is_active') && !isset($dataToUpdate['is_active'])) $dataToUpdate['is_active'] = 1;
                if (Schema::hasColumn($table, 'slug') && !isset($dataToUpdate['slug'])) {
                    $dataToUpdate['slug'] = Str::slug($title) . '-' . Str::lower(Str::random(6));
                }
                if (Schema::hasColumn($table, 'type') && !isset($dataToUpdate['type'])) $dataToUpdate['type'] = 'faq';
                if (Schema::hasColumn($table, 'created_by') && !isset($dataToUpdate['created_by'])) $dataToUpdate['created_by'] = auth()->id() ?? 0;
                if (Schema::hasColumn($table, 'updated_by') && !isset($dataToUpdate['updated_by'])) $dataToUpdate['updated_by'] = auth()->id() ?? 0;

                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchantId, 'title' => $title],
                    $dataToUpdate
                );

                $imported++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw new \RuntimeException($e->getMessage());
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    private function notifyResult(array $result): void
    {
        $msg = "Import selesai: {$result['imported']} item.";
        if (($result['failed'] ?? 0) > 0) {
            $msg .= " ⚠️ Gagal: {$result['failed']}. Contoh: " . ($result['errors'][0] ?? '-');
            Notification::make()->title($msg)->warning()->send();
            return;
        }

        Notification::make()->title($msg)->success()->send();
    }
}
