<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateMemberInvite extends CreateRecord
{
    protected static string $resource = MemberInviteResource::class;

    public int $merchantId = 0;

    public function mount(): void
    {
        parent::mount();

        $this->merchantId = (int) (MerchantContext::id() ?? 0);

        // Jika context belum ada, jangan lempar error; kasih notif + redirect aman.
        if ($this->merchantId <= 0) {
            Notification::make()
                ->title('Merchant context not found')
                ->body('Silakan pilih / set merchant terlebih dahulu (MerchantContext belum ter-set).')
                ->danger()
                ->send();

            $this->redirect(MemberInviteResource::getUrl('index'));
            return;
        }

        // Prefill sesuai requirement: merchant hanya invite student & langsung issued
        $this->form->fill([
            'merchant_id' => $this->merchantId,
            'role' => 'student',
            'status' => 'issued',
            'expires_at' => now()->addDays(7),
            'token' => Str::random(48),
            'requested_at' => now(),
            'created_by_user_id' => auth()->id(),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $merchantId = (int) (MerchantContext::id() ?? $this->merchantId);

        $data['merchant_id'] = $merchantId;
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));

        // Paksa sesuai requirement (jangan bisa diubah dari client)
        $data['role'] = 'student';
        $data['status'] = 'issued';

        $data['token'] = $data['token'] ?: Str::random(48);
        $data['requested_at'] = $data['requested_at'] ?? now();
        $data['expires_at'] = $data['expires_at'] ?? now()->addDays(7);
        $data['created_by_user_id'] = $data['created_by_user_id'] ?? auth()->id();

        return $data;
    }
}
