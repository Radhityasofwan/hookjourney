<?php

namespace App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;

use App\Filament\Merchant\Resources\ChatbotKbItemResource;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Actions as FormActions;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Features\SupportRedirects\Redirector;

class ListChatbotKbItems extends ListRecords
{
    protected static string $resource = ChatbotKbItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Actions\Action::make('importFile')
                ->label('Import (CSV/XLSX)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalWidth('md')
                ->form([
                    Section::make('Panduan Impor File')
                        ->description("Format disarankan (XLSX): Kolom A=Pertanyaan, Kolom B=Variasi Jawaban dipisah '||'.\nFormat lama tetap didukung (TXT/CSV pipe): Pertanyaan|Jawaban1|Jawaban2|...")
                        ->schema([
                            FormActions::make([
                                FormAction::make('downloadTemplate')
                                    ->label('Download Template XLSX')
                                    ->color('success')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->url(route('merchant.chatbot.kb.template'), true)
                                    ->openUrlInNewTab(),
                            ])->fullWidth()->alignCenter(),

                            FileUpload::make('file')
                                ->label('Pilih File Impor')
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
                        ->label('Data Impor (Paste di sini)')
                        ->rows(12)
                        ->required()
                        ->placeholder("Pertanyaan Kunci 1|Jawaban 1a|Jawaban 1b|Jawaban 1c\nPertanyaan Kunci 2|Jawaban 2a|Jawaban 2b|Jawaban 2c")
                        ->helperText("Setiap baris = 1 item KB. Pisahkan kolom dengan '|' (pipe). Minimal ada 1 jawaban."),
                ])
                ->action(fn (array $data) => $this->handleImportInstant($data)),
        ];
    }

    /**
     * Ambil merchant id (prioritas MerchantContext, fallback auth user).
     */
    protected function getMerchantId(): ?int
    {
        $id = MerchantContext::id();
        if ($id) return (int) $id;

        $user = auth()->user();
        return $user?->merchant_id ? (int) $user->merchant_id : null;
    }

    protected function handleImportFile(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) {
            Notification::make()
                ->title('Error')
                ->body('Merchant ID tidak ditemukan. Pastikan user login punya merchant_id / konteks merchant aktif.')
                ->danger()
                ->send();

            return null;
        }

        if (!isset($data['file'])) {
            Notification::make()
                ->title('Error')
                ->body('File upload gagal atau tidak ditemukan.')
                ->danger()
                ->send();

            return null;
        }

        // Bersihkan flash message sebelumnya
        session()->forget(['success', 'error']);

        $uploaded = $this->normalizeToUploadedFile($data['file']);
        if (!$uploaded) {
            Notification::make()
                ->title('Error')
                ->body('File tidak valid / tidak bisa dibaca.')
                ->danger()
                ->send();

            return null;
        }

        $request = new HttpRequest();
        $request->merge(['merchant_id' => $merchantId]);
        $request->files->set('file', $uploaded);

        // Panggil controller
        app(\App\Http\Controllers\Merchant\ChatbotImportController::class)->importFile($request);

        $this->notifyFromSessionOrFallback();

        // ✅ Cara paling kompatibel lintas versi Filament: reload page (table pasti refresh)
        return redirect()->to(static::getResource()::getUrl('index'));
    }

    protected function handleImportInstant(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) {
            Notification::make()
                ->title('Error')
                ->body('Merchant ID tidak ditemukan. Pastikan user login punya merchant_id / konteks merchant aktif.')
                ->danger()
                ->send();

            return null;
        }

        session()->forget(['success', 'error']);

        $request = new HttpRequest();
        $request->merge([
            'merchant_id' => $merchantId,
            'text_data' => $data['text_data'] ?? '',
        ]);

        app(\App\Http\Controllers\Merchant\ChatbotImportController::class)->importInstant($request);

        $this->notifyFromSessionOrFallback();

        // ✅ Reload page (table pasti refresh)
        return redirect()->to(static::getResource()::getUrl('index'));
    }

    /**
     * Convert TemporaryUploadedFile / UploadedFile / string path -> UploadedFile
     */
    private function normalizeToUploadedFile(mixed $file): ?UploadedFile
    {
        // 1) Already UploadedFile
        if ($file instanceof UploadedFile) {
            return $file;
        }

        // 2) Livewire TemporaryUploadedFile (punya getRealPath)
        if (is_object($file) && method_exists($file, 'getRealPath')) {
            $realPath = $file->getRealPath();
            $originalName = method_exists($file, 'getClientOriginalName')
                ? $file->getClientOriginalName()
                : (method_exists($file, 'getFilename') ? $file->getFilename() : 'import-file');

            $mime = method_exists($file, 'getMimeType') ? $file->getMimeType() : null;

            if ($realPath && is_file($realPath)) {
                return new UploadedFile(
                    $realPath,
                    $originalName,
                    $mime,
                    null,
                    true // test mode
                );
            }
        }

        // 3) Fallback: string path
        if (is_string($file) && $file !== '' && is_file($file)) {
            return new UploadedFile($file, basename($file), null, null, true);
        }

        return null;
    }

    /**
     * Ambil pesan dari session()->get('success'/'error') yang di-flash oleh controller.
     */
    private function notifyFromSessionOrFallback(): void
    {
        $success = session()->get('success');
        $error = session()->get('error');

        if ($success) {
            Notification::make()
                ->title(Str::limit((string) $success, 140))
                ->success()
                ->send();
            return;
        }

        if ($error) {
            Notification::make()
                ->title(Str::limit((string) $error, 140))
                ->danger()
                ->send();
            return;
        }

        Notification::make()
            ->title('Import selesai diproses.')
            ->success()
            ->send();
    }
}
