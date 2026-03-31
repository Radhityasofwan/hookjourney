<?php

namespace App\Filament\Merchant\Resources\LandingPageResource\Pages;

use App\Filament\Merchant\Resources\LandingPageResource;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLandingPages extends ListRecords
{
    protected static string $resource = LandingPageResource::class;

    public function mount(): void
    {
        $m = Merchant::find(MerchantContext::id());

        // [GATING CHECK]
        if (! $m || ! $m->featureEnabled('landing_builder')) {
            Notification::make()
                ->title('Fitur Terkunci')
                ->body('Upgrade paket Anda untuk membuka fitur Custom Landing Page.')
                ->warning()
                ->duration(5000)
                ->send();

            // Redirect ke Dashboard atau halaman lain yang aman
            $this->redirect(route('filament.merchant.pages.dashboard'));
            return;
        }

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}