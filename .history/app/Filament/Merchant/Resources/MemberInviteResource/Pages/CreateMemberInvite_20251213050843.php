<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateMemberInvite extends CreateRecord
{
    protected static string $resource = MemberInviteResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // ✅ Auto-attach tenant merchant_id (biar gak NULL constraint error)
        $tenant = Filament::getTenant();

        if ($tenant) {
            $data['merchant_id'] = $tenant->id;
        }

        // ✅ Normalize email
        if (! empty($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        // Optional: default status kalau form tidak menyediakannya
        $data['status'] ??= 'pending_request';

        return $data;
    }
}
