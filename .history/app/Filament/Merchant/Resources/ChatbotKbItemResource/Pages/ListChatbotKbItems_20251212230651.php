<?php

namespace App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;

use App\Filament\Merchant\Resources\ChatbotKbItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListChatbotKbItems extends ListRecords
{
    protected static string $resource = ChatbotKbItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
