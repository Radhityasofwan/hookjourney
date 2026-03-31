<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditMemberInvite extends EditRecord
{
    protected static string $resource = MemberInviteResource::class;

    public function mount($record): void
    {
        parent::mount($record);

        // Pastikan hidden fields tetap konsisten saat edit
        $state = $this->form->getState();

        $this->form->fill(array_merge($state, [
            'merchant_id' => $this->record->merchant_id,
            'token' => $this->record->token ?: Str::random(48),
        ]));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // merchant_id jangan boleh berubah / jadi null
        $data['merchant_id'] = $this->record->merchant_id;
        $data['email'] = $this->record->email; // email disabled on edit

        return $data;
    }
}
