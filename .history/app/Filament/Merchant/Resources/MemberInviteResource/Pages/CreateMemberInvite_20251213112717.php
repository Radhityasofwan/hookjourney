<?php

namespace App\Filament\Merchant\Resources\MemberInviteResource\Pages;

use App\Filament\Merchant\Resources\MemberInviteResource;
use App\Support\MerchantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class CreateMemberInvite extends CreateRecord
{
    protected static string $resource = MemberInviteResource::class;

    public int $merchantId;

    public function mount(): void
    {
        parent::mount();

        $this->merchantId = (int) MerchantContext::id();

        // Kalau merchant context kosong, jangan lanjut (ini yang bikin merchant_id null)
        abort_if(! $this->merchantId, 403, 'Merchant context missing.');

        // Isi default ke state Livewire (PENTING: agar /livewire/update ikut kebawa)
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
        // Paksa merchant_id selalu ada walau request Livewire berbeda route
        $data['merchant_id'] = $this->merchantId;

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
            // Kalau ada UNIQUE constraint (merchant_id + email) dari DB
            // biar user dapat feedback jelas, bukan “stuck”
            if (str_contains(strtolower($e->getMessage()), 'unique')) {
                $this->addError('data.email', 'Email ini sudah pernah di-invite untuk merchant ini.');
            }

            throw $e;
        }
    }
}
