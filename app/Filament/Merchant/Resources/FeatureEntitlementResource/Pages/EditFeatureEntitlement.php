<?php

namespace App\Filament\Merchant\Resources\FeatureEntitlementResource\Pages;

use App\Filament\Merchant\Resources\FeatureEntitlementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFeatureEntitlement extends EditRecord
{
    protected static string $resource = FeatureEntitlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
