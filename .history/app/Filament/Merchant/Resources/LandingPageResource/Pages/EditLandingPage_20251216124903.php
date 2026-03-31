<?php

namespace App\Filament\Merchant\Resources\LandingPageResource\Pages;

use App\Filament\Merchant\Resources\LandingPageResource;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLandingPage extends EditRecord
{
    protected static string $resource = LandingPageResource::class;

    public function mount($record): void
    {
        $m = Merchant::find(MerchantContext::id());

        if (! $m || ! $m->featureEnabled('landing_builder')) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body('Fitur Landing Builder tidak tersedia di paket Anda.')
                ->danger()
                ->send();

            $this->redirect(route('filament.merchant.pages.dashboard'));
            return;
        }

        parent::mount($record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}