<?php

namespace App\Filament\Merchant\Resources\MembershipResource\Pages;

use App\Filament\Merchant\Resources\MembershipResource;
use App\Models\MerchantUser;
use App\Models\Package;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;

class CreateMembership extends CreateRecord
{
    protected static string $resource = MembershipResource::class;

    public function mount(): void
    {
        parent::mount();

        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0) {
            Notification::make()
                ->title('Merchant context not found')
                ->body('Silakan set / pilih merchant terlebih dahulu.')
                ->danger()
                ->send();

            $this->redirect(MembershipResource::getUrl('index'));
            return;
        }

        // Prefill default aman
        $this->form->fill([
            'merchant_id' => $merchantId,
            'status'      => 'active',
            'started_at'  => now(),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);
        $data['merchant_id'] = $merchantId;

        // default started_at kalau kosong
        if (empty($data['started_at'])) {
            $data['started_at'] = now();
        }

        // auto hitung expires_at dari package.duration_days jika tersedia dan user belum isi
        if (empty($data['expires_at']) && !empty($data['package_id'])) {
            $pkg = Package::query()->find($data['package_id']);

            if ($pkg && Schema::hasColumn('packages', 'duration_days') && !empty($pkg->duration_days)) {
                $data['expires_at'] = now()->addDays((int) $pkg->duration_days);
            }
        }

        // optional: pastikan user masuk merchant_users (biar konsisten “member”)
        if (
            !empty($data['user_id'])
            && Schema::hasTable('merchant_users')
            && Schema::hasColumn('merchant_users', 'merchant_id')
            && Schema::hasColumn('merchant_users', 'user_id')
        ) {
            $payload = ['role' => 'student'];

            if (Schema::hasColumn('merchant_users', 'status')) {
                $payload['status'] = 'active';
            }

            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchantId, 'user_id' => (int) $data['user_id']],
                $payload
            );
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        // Auto-seed entitlements setelah create:
        // - kalau ada package -> seed dari package
        // - kalau tidak -> seed baseline merchant
        $record = $this->record;

        $record->loadMissing(['package', 'merchant']);

        try {
            if ($record->package) {
                $record->seedFeatureEntitlementsFromPackage($record->package, true);

                Notification::make()
                    ->title('Member created')
                    ->body('Features synced from package.')
                    ->success()
                    ->send();
            } else {
                $record->seedFeatureEntitlementsFromMerchant(true);

                Notification::make()
                    ->title('Member created')
                    ->body('Features seeded from merchant baseline.')
                    ->success()
                    ->send();
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Member created, but sync failed')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }
}
