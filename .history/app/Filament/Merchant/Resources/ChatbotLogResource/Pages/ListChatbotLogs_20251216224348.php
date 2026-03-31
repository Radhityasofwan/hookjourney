<?php

namespace App\Filament\Merchant\Resources\ChatbotLogResource\Pages;

use App\Filament\Merchant\Resources\ChatbotLogResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Notifications\Notification;

class ListChatbotLogs extends ListRecords
{
    protected static string $resource = ChatbotLogResource::class;

    public function mount(): void
    {
        parent::mount();

        // ✅ Gate by merchant package feature (locked mode)
        if (! ChatbotLogResource::isFeatureEnabled()) {
            Notification::make()
                ->title('Fitur terkunci')
                ->body('Upgrade paket anda untuk membuka Chatbot Logs & Knowledge Base.')
                ->warning()
                ->send();

            // Kembali ke dashboard panel merchant (ubah jika dashboard kamu berbeda)
            $this->redirect(url('/merchant'), navigate: true);
        }
    }

    protected function getHeaderActions(): array
    {
        // ✅ Logs: tidak butuh CreateAction
        return [];
    }
}
