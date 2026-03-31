<?php

namespace App\Filament\Merchant\Resources\ChatbotLogResource\Pages;

use App\Filament\Merchant\Resources\ChatbotLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListChatbotLogs extends ListRecords
{
    protected static string $resource = ChatbotLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
