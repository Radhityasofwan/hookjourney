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
                            // [FIX] Menggunakan Forms\Components\Actions untuk membungkus FormAction
                            FormActions::make([
                                FormAction::make('downloadTemplate')
                                    ->label('Download Template CSV')
                                    ->color('success')
                                    // [FIX] Mengganti ikon 'o-download' yang error menjadi 'heroicon-o-arrow-down-tray'
                                    ->icon('heroicon-o-arrow-down-tray') 
                                    ->url(route('merchant.chatbot.kb.template', ['merchant' => $this->getMerchantSlug()]), true) 
                                    ->openUrlInNewTab(),
                            ])->fullWidth()->alignCenter(),
                            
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
                        // [FIX & Sederhana] Panduan Input TXT
                        ->placeholder("Pertanyaan Kunci 1|Jawaban 1a|Jawaban 1b\nPertanyaan Kunci 2|Jawaban 2a")
                        ->helperText('Format Wajib: [Pertanyaan Kunci] | [Jawaban Versi 1] | [Jawaban Versi 2] | ... (Setiap baris adalah satu Item KB)'),
                ])
                ->action(fn (array $data) => $this->handleImportInstant($data)),
        ];
    }
    
    // --- Custom Logic Handlers ---

    // [FIX] Mengambil ID langsung dari Konteks Merchant (Paling Aman di Filament)
    protected function getMerchantId(): ?int
    {
        return MerchantContext::id();
    }
    
    // [NEW] Helper untuk mendapatkan Slug Merchant
    protected function getMerchantSlug(): string
    {
        $id = $this->getMerchantId();
        return \App\Models\Merchant::find($id)->slug ?? 'default';
    }

    protected function handleImportFile(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) return Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();

        $merchant = \App\Models\Merchant::find($merchantId);
        if (!$merchant) return Notification::make()->title('Error')->body('Merchant tidak valid.')->danger()->send();


        // Panggil Controller yang menghandle logic Impor File
        // Kita harus menyimulasikan request dengan file yang diupload.
        $request = new \Illuminate\Http\Request();
        
        // Simulasikan Request File Upload
        // [Safety Check] Pastikan file ada sebelum mencoba menggunakan path
        if (!isset($data['file'])) {
             return Notification::make()->title('Error')->body('File upload gagal atau tidak ditemukan.')->danger()->send();
        }
        
        $path = \Illuminate\Support\Facades\Storage::disk('local')->path($data['file']);
        $file = new \Illuminate\Http\UploadedFile($path, basename($path), null, null, true);
        
        $request->files->set('file', $file);
        
        $response = (new \App\Http\Controllers\Merchant\ChatbotImportController)->importFile($request, $merchant);
        
        $this->processControllerResponse($response);
    }
    
    protected function handleImportInstant(array $data)
    {
        $merchantId = $this->getMerchantId();
        if (!$merchantId) return Notification::make()->title('Error')->body('Merchant ID tidak ditemukan.')->danger()->send();
        
        $merchant = \App\Models\Merchant::find($merchantId);
        if (!$merchant) return Notification::make()->title('Error')->body('Merchant tidak valid.')->danger()->send();


        // Panggil Controller yang menghandle logic Impor Instan
        $request = (new \Illuminate\Http\Request())->merge(['text_data' => $data['text_data']]);
        $response = (new \App\Http\Controllers\Merchant\ChatbotImportController)->importInstant($request, $merchant);
        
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
            
            // [FIX FINAL] Dispatch event Livewire yang menginstruksikan tabel untuk refresh
            // Ini akan memicu metode refresh pada komponen tabel, mengatasi BadMethodCallException
            $this->dispatch('refreshTable'); 
            
            // Kita tidak perlu dispatch 'close-modal' lagi karena Filament menutupnya setelah action berhasil.
        }
    }
}