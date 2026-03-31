<?php

namespace App\Filament\Merchant\Resources\LandingPageResource\Pages;

use App\Filament\Merchant\Resources\LandingPageResource;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLandingPage extends CreateRecord
{
    protected static string $resource = LandingPageResource::class;

    public function mount(): void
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

        parent::mount();
    }
}