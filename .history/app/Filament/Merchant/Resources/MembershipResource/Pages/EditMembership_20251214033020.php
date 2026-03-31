<?php

namespace App\Filament\Merchant\Resources\MembershipResource\Pages;

use App\Filament\Merchant\Resources\MembershipResource;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditMembership extends EditRecord
{
    protected static string $resource = MembershipResource::class;

    public function mount($record): void
    {
        parent::mount($record);

        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId <= 0 || (int) ($this->record->merchant_id ?? 0) !== $merchantId) {
            Notification::make()
                ->title('Forbidden')
                ->body('Merchant context tidak valid untuk data ini.')
                ->danger()
                ->send();

            $this->redirect(MembershipResource::getUrl('index'));
            return;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyPackage')
                ->label('Apply Package')
                ->icon('heroicon-o-bolt')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->loadMissing(['package', 'merchant']);

                    if (! $this->record->package) {
                        Notification::make()
                            ->title('No package selected')
                            ->body('Pilih package dulu, lalu Save changes.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $this->record->seedFeatureEntitlementsFromPackage($this->record->package, true);

                    Notification::make()
                        ->title('Features synced from package')
                        ->success()
                        ->send();
                }),

            Action::make('seedMerchantBaseline')
                ->label('Seed Merchant Baseline')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->loadMissing('merchant');
                    $this->record->seedFeatureEntitlementsFromMerchant(true);

                    Notification::make()
                        ->title('Member features seeded from merchant baseline')
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Hard safety: jangan biarkan merchant_id/user_id berpindah merchant lewat edit (sinkron create/edit)
        $data['merchant_id'] = $this->record->merchant_id;
        $data['user_id'] = $this->record->user_id;

        return $data;
    }
}
