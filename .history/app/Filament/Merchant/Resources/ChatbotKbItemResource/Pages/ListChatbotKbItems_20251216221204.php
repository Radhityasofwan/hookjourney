<?php

namespace App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;

use App\Filament\Merchant\Resources\ChatbotKbItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\Actions as FormActions;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use App\Support\MerchantContext;

class ListChatbotKbItems extends ListRecords
{
    protected static string $resource = ChatbotKbItemResource::class;

    protected function getHeaderActions(): array
    {
        $merchantId = $this->getMerchantId();

        return [
            Actions\CreateAction::make(),

            Actions\Action::make('importFile')
                ->label('Import (CSV/Excel)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalWidth('md')
                ->form([
                    Section::make('Panduan Impor File')
                        ->description('XLSX: Kolom A=Pertanyaan, Kolom B/C/D... = Variasi Jawaban. TXT/CSV: gunakan pipe (|).')
                        ->schema([
                            FormActions::make([
                                FormAction::make('downloadTemplate')
                                    ->label('Download Template Excel')
                                    ->color('success')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->url(
                                        URL::signedRoute('merchant.chatbot.kb.template', [
                                            'merchant_id' => $merchantId,
                                        ]),
                                        true
                                    )
                                    ->openUrlInNewTab(),
                            ])->fullWidth()->alignCenter(),

                            FileUpload::make('file')
                                ->label('Pilih File Impor')
                                ->required()
                                ->acceptedFileTypes([
                                    'text/csv',
                                    'text/plain',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'application/vnd.ms-excel'
                                ])
                                ->disk('local')
                                ->directory('temp-imports')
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
                        ->rows(10)
                        ->required()
                        ->placeholder("Pertanyaan|Jawaban 1|Jawaban 2|Jawaban 3\nPertanyaan lain|Jawaban A|Jawaban B")
                        ->helperText('Format: 1 baris = 1 item. Pakai "|" sebagai pemisah kolom.'),
                ])
                ->action(fn (array $data) => $this->handleImportInstant($data)),
        ];
    }

    protected function getMerchantId(): ?int
    {
        return MerchantContext::id();
    }

    protected function handleImportFile(array $data): void
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) {
            Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();
            return;
        }

        if (!isset($data['file'])) {
            Notification::make()->title('Error')->body('File upload gagal atau tidak ditemukan.')->danger()->send();
            return;
        }

        $path = Storage::disk('local')->path($data['file']);
        $file = new \Illuminate\Http\UploadedFile($path, basename($path), null, null, true);

        $request = new \Illuminate\Http\Request();
        $request->merge(['merchant_id' => $merchantId]);
        $request->files->set('file', $file);

        $response = app(\App\Http\Controllers\Merchant\ChatbotImportController::class)->importFile($request);

        $this->notifyFromResponse($response);
        $this->resetTable(); // ✅ refresh table yang benar di Filament
        $this->dispatch('close-modal');
    }

    protected function handleImportInstant(array $data): void
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) {
            Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();
            return;
        }

        $request = new \Illuminate\Http\Request();
        $request->merge([
            'merchant_id' => $merchantId,
            'text_data' => $data['text_data'] ?? '',
        ]);

        $response = app(\App\Http\Controllers\Merchant\ChatbotImportController::class)->importInstant($request);

        $this->notifyFromResponse($response);
        $this->resetTable(); // ✅ refresh table yang benar di Filament
        $this->dispatch('close-modal');
    }

    protected function notifyFromResponse($response): void
    {
        if ($response instanceof \Illuminate\Http\RedirectResponse) {
            $message = $response->getSession()->get('success') ?: $response->getSession()->get('error');

            if ($message) {
                $type = $response->getSession()->get('success') ? 'success' : 'danger';
                Notification::make()
                    ->title(Str::limit($message, 120))
                    ->{$type}()
                    ->send();
            }
        }
    }
}
