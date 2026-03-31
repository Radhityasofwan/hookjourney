<?php

namespace App\Filament\Merchant\Resources\MembershipResource\Pages;

use App\Filament\Merchant\Resources\MembershipResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMembership extends EditRecord
{
    protected static string $resource = MembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Jangan izinkan pindah user_id saat edit
        $data['user_id'] = $this->record->user_id;
        $data['merchant_id'] = $this->record->merchant_id;

        return $data;
    }
}
