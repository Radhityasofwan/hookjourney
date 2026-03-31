<?php

namespace App\Filament\Merchant\Resources\MembershipResource\Pages;

use App\Filament\Merchant\Resources\MembershipResource;
use App\Models\MerchantUser;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateMembership extends CreateRecord
{
    protected static string $resource = MembershipResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0) {
            Notification::make()->title('Merchant context not found')->danger()->send();
            $this->halt();
        }

        $data['merchant_id'] = $merchantId;

        // default safety
        $data['status'] = $data['status'] ?? 'active';
        $data['started_at'] = $data['started_at'] ?? now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);
        $record = $this->getRecord();

        // pastikan pivot merchant_users ada untuk student
        if ($merchantId > 0 && $record?->user_id) {
            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchantId, 'user_id' => (int) $record->user_id],
                ['role' => 'student', 'status' => 'active']
            );
        }
    }
}
