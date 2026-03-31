
<?php

namespace App\Filament\Merchant\Pages;

use Filament\Pages\Page;

class Branding extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationGroup = 'Setup';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.merchant.pages.branding';
}
