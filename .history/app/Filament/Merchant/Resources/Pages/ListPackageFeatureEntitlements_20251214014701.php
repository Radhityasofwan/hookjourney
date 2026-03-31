<?php

namespace App\Filament\Merchant\Resources\PackageFeatureEntitlementResource\Pages;

use App\Filament\Merchant\Resources\PackageFeatureEntitlementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPackageFeatureEntitlements extends ListRecords
{
    protected static string $resource = PackageFeatureEntitlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
