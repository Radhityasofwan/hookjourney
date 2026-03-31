<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditMemberInvite extends EditRecord
{
    protected static string $resource = MemberInviteResource::class;

    public function mount($record): void
    {
        parent::mount($record);

        $merchantId = MemberInviteResource::resolveMerchantId();

        // kalau context tidak match, jangan izinkan edit (biar tidak random merchant)
        if ($merchantId <= 0 || (int) $this->record->merchant_id !== (int) $merchantId) {
            Notification::make()
                ->title('Unauthorized')
                ->body('Kamu tidak punya akses ke invite ini atau merchant context belum ter-set.')
                ->danger()
                ->send();

            $this->redirect(MemberInviteResource::getUrl('index'));
            return;
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // lock merchant_id & email
        $data['merchant_id'] = $this->record->merchant_id;
        $data['email'] = $this->record->email;

        return $data;
    }
}
