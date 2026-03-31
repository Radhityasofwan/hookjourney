<?php

namespace App\Filament\Merchant\Pages;

use Filament\Pages\Page;

class BrandingSettings extends Page
{
    /**
     * ✅ Hide dari sidebar (karena kita pakai Branding.php sebagai page utama).
     */
    protected static bool $shouldRegisterNavigation = false;

    /**
     * View tetap boleh ada, tapi tidak akan dipakai dari navigasi.
     */
    protected static string $view = 'filament.merchant.pages.branding-settings';
}
