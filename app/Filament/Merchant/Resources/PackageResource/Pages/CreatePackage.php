<?php

namespace App\Filament\Merchant\Resources\PackageResource\Pages;

use App\Filament\Merchant\Resources\PackageResource;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePackage extends CreateRecord
{
    protected static string $resource = PackageResource::class;

    public function mount(): void
    {
        parent::mount();

        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0) {
            Notification::make()
                ->title('Merchant context not found')
                ->body('Silakan pilih / set merchant terlebih dahulu (MerchantContext belum ter-set).')
                ->danger()
                ->send();

            $this->redirect(PackageResource::getUrl('index'));
            return;
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Kalau tabel packages punya merchant_id, paksa merchant_id = context
        if (\Illuminate\Support\Facades\Schema::hasColumn('packages', 'merchant_id')) {
            $data['merchant_id'] = (int) (MerchantContext::id() ?? 0);
        }

        return $data;
    }
}
