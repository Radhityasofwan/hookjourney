<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateMemberInvite extends CreateRecord
{
    protected static string $resource = MemberInviteResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // kalau merchant panel kamu memakai tenancy, biasanya tenant = Merchant aktif
        $tenant = filament()->getTenant();

        if ($tenant && isset($tenant->id) && empty($data['merchant_id'])) {
            $data['merchant_id'] = $tenant->id;
        }

        $data['email'] = strtolower(trim($data['email']));
        $data['token'] = $data['token'] ?? Str::random(48);
        $data['status'] = $data['status'] ?? 'issued';
        $data['expires_at'] = $data['expires_at'] ?? now()->addDays(7);
        $data['approved_at'] = $data['approved_at'] ?? now();
        $data['approved_by_user_id'] = $data['approved_by_user_id'] ?? auth()->id();

        return $data;
    }
}
