<?php

namespace App\Filament\Merchant\Resources\PackageResource\Pages;

use App\Filament\Merchant\Resources\PackageResource;
use App\Support\MerchantContext;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPackages extends ListRecords
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        $hasMerchant = (int) (MerchantContext::id() ?? 0) > 0;

        return [
            Actions\CreateAction::make()
                ->label('New package')
                ->visible($hasMerchant),

            Actions\Action::make('setMerchantFirst')
                ->label('Set merchant dulu')
                ->color('warning')
                ->icon('heroicon-o-exclamation-triangle')
                ->visible(! $hasMerchant)
                ->action(function () {
                    Notification::make()
                        ->title('Merchant context not found')
                        ->body('Silakan pilih / set merchant terlebih dahulu sebelum membuat package.')
                        ->warning()
                        ->send();
                }),
        ];
    }
}
