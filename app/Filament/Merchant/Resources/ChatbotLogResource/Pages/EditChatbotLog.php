<?php

namespace App\Filament\Merchant\Resources\ChatbotLogResource\Pages;

use App\Filament\Merchant\Resources\ChatbotLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditChatbotLog extends EditRecord
{
    protected static string $resource = ChatbotLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
