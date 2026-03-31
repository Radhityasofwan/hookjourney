<?php

namespace App\Filament\Merchant\Resources\PackageResource\Pages;

use App\Filament\Merchant\Resources\PackageResource;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    public function mount($record): void
    {
        parent::mount($record);

        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0) {
            Notification::make()
                ->title('Merchant context not found')
                ->body('Silakan pilih / set merchant terlebih dahulu.')
                ->danger()
                ->send();

            $this->redirect(PackageResource::getUrl('index'));
            return;
        }

        // Hard safety: kalau packages punya merchant_id, pastikan milik merchant ini
        if (Schema::hasColumn('packages', 'merchant_id')) {
            if ((int) ($this->record->merchant_id ?? 0) !== $merchantId) {
                Notification::make()
                    ->title('Forbidden')
                    ->body('Merchant context tidak valid untuk data ini.')
                    ->danger()
                    ->send();

                $this->redirect(PackageResource::getUrl('index'));
                return;
            }
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (Schema::hasColumn('packages', 'merchant_id')) {
            $data['merchant_id'] = $this->record->merchant_id; // jangan bisa pindah merchant
        }

        return $data;
    }
}
