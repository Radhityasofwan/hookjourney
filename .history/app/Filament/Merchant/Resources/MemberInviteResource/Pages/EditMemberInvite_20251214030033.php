<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditMemberInvite extends EditRecord
{
    protected static string $resource = MemberInviteResource::class;

    public function mount($record): void
    {
        parent::mount($record);

        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0 || (int) $this->record->merchant_id !== $merchantId) {
            Notification::make()
                ->title('Forbidden')
                ->body('Merchant context tidak valid untuk data ini.')
                ->danger()
                ->send();

            $this->redirect(MemberInviteResource::getUrl('index'));
            return;
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['merchant_id'] = $this->record->merchant_id;
        $data['email'] = $this->record->email;

        $data['role'] = 'student';
        $data['status'] = $this->record->status;

        // token tidak berubah saat edit
        $data['token'] = $this->record->token;

        return $data;
    }
}
