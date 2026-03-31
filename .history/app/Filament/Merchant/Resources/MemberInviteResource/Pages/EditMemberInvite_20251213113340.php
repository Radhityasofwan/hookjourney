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

        $this->form->fill(array_merge($this->form->getState(), [
            'merchant_id' => $this->record->merchant_id,
            'token' => $this->record->token ?: Str::random(48),
        ]));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['merchant_id'] = $this->record->merchant_id;
        $data['email'] = $this->record->email; // kalau email di-disable saat edit

        return $data;
    }
}
