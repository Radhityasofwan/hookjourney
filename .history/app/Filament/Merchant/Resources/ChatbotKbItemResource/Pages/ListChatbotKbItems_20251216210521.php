<?php

namespace App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;

use App\Filament\Merchant\Resources\ChatbotKbItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Section;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ListChatbotKbItems extends ListRecords
{
    protected static string $resource = ChatbotKbItemResource::class;

    protected function getHeaderActions(): array
    {
        $merchantId = $this->getMerchantId();

        return [
            Actions\CreateAction::make(),

            // ACTION 1: Impor dari File (CSV/Excel)
            Actions\Action::make('importFile')
                ->label('Import (CSV/Excel)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalWidth('md')
                ->form([
                    Section::make('Panduan Impor File')
                        ->description('File harus berformat CSV atau XLSX (kolom dipisahkan oleh | (pipe)).')
                        ->schema([
                            Actions\Action::make('downloadTemplate')
                                ->label('Download Template CSV')
                                ->color('success')
                                ->icon('heroicon-o-download')
                                ->url(route('merchant.chatbot.kb.template', ['merchant' => $merchantId]), true)
                                ->openUrlInNewTab(),
                            
                            FileUpload::make('file')
                                ->label('Pilih File Impor')
                                ->required()
                                ->acceptedFileTypes(['text/csv', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])
                                ->disk('local')
                                ->directory('temp-imports')
                                ->storeFiles(false)
                                ->helperText('Maksimum 2MB.'),
                        ])
                ])
                ->action(fn (array $data) => $this->handleImportFile($data)),
                
            // ACTION 2: Impor Instan (TXT Paste)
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
                        ->placeholder("Pertanyaan Kunci 1|Jawaban 1a|Jawaban 1b\nPertanyaan Kunci 2|Jawaban 2a")
                        ->helperText('Setiap baris adalah 1 Item KB. Pisahkan Pertanyaan Kunci dan Variasi Jawaban menggunakan simbol | (pipe).'),
                ])
                ->action(fn (array $data) => $this->handleImportInstant($data)),
        ];
    }
    
    // --- Custom Logic Handlers ---

    protected function getMerchantId(): ?int
    {
        return optional(\App\Models\Merchant::where('slug', request()->route('merchant'))->first())->id;
    }

    protected function handleImportFile(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) return Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();

        // Panggil Controller yang menghandle logic Impor File
        $request = request()->merge(['file' => $data['file']]);
        $response = (new \App\Http\Controllers\Merchant\ChatbotImportController)->importFile($request, \App\Models\Merchant::find($merchantId));
        
        $this->processControllerResponse($response);
    }
    
    protected function handleImportInstant(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) return Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();

        // Panggil Controller yang menghandle logic Impor Instan
        $request = request()->merge(['text_data' => $data['text_data']]);
        $response = (new \App\Http\Controllers\Merchant\ChatbotImportController)->importInstant($request, \App\Models\Merchant::find($merchantId));
        
        $this->processControllerResponse($response);
    }

    protected function processControllerResponse($response): void
    {
        if ($response instanceof \Illuminate\Http\RedirectResponse) {
            $notificationType = $response->getSession()->get('success') ? 'success' : 'danger';
            $message = $response->getSession()->get('success') ?: $response->getSession()->get('error');
            
            if ($message) {
                Notification::make()->title(Str::limit($message, 100))->$notificationType()->send();
            }
            
            // Reload list records setelah impor (Filament default behavior)
            $this->js('$refresh');
        }
    }
}