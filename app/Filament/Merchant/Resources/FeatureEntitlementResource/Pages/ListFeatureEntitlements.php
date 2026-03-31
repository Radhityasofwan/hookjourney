<?php

namespace App\Filament\Merchant\Resources\FeatureEntitlementResource\Pages;

use App\Filament\Merchant\Resources\FeatureEntitlementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFeatureEntitlements extends ListRecords
{
    protected static string $resource = FeatureEntitlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
