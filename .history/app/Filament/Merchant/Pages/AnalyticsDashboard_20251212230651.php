<?php

namespace App\Filament\Merchant\Pages;

use Filament\Pages\Page;

class AnalyticsDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Analytics';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.merchant.pages.analytics-dashboard';
}
