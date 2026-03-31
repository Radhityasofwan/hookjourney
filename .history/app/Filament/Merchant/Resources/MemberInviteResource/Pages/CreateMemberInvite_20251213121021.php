<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateMemberInvite extends CreateRecord
{
    protected static string $resource = MemberInviteResource::class;

    public int $merchantId = 0;

    public function mount(): void
    {
        parent::mount();

        $this->merchantId = MemberInviteResource::resolveMerchantId();

        // Merchant context belum ada -> kasih notif, redirect aman.
        if ($this->merchantId <= 0) {
            Notification::make()
                ->title('Merchant context not found')
                ->body('Silakan pilih / set merchant terlebih dahulu (MerchantContext belum ter-set).')
                ->danger()
                ->send();

            $this->redirect(MemberInviteResource::getUrl('index'));
            return;
        }

        $this->form->fill([
            'merchant_id' => $this->merchantId,
            'status' => 'pending_request',
            'role' => 'student',
            'expires_at' => now()->addDays(7),
            'token' => Str::random(48),
            'requested_at' => now(),
            'created_by_user_id' => auth()->id(),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['merchant_id'] = $this->merchantId ?: MemberInviteResource::resolveMerchantId();
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));
        $data['token'] = $data['token'] ?: Str::random(48);
        $data['requested_at'] = $data['requested_at'] ?? now();
        $data['expires_at'] = $data['expires_at'] ?? now()->addDays(7);
        $data['created_by_user_id'] = $data['created_by_user_id'] ?? auth()->id();

        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        try {
            return static::getModel()::create($data);
        } catch (QueryException $e) {
            // tangani unique constraint jadi error form, bukan 500
            $msg = strtolower($e->getMessage());
            if (str_contains($msg, 'unique') || str_contains($msg, 'duplicate')) {
                throw ValidationException::withMessages([
                    'data.email' => 'Email ini sudah pernah di-invite untuk merchant ini.',
                ]);
            }

            throw $e;
        }
    }
}
