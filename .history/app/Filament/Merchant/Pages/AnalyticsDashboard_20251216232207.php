<?php

namespace App\Filament\Merchant\Pages;

use App\Support\MerchantContext;
use Filament\Pages\Page;

// Widgets
use App\Filament\Merchant\Widgets\Analytics\KpiOverviewWidget;
use App\Filament\Merchant\Widgets\Analytics\ContentHealthWidget;
use App\Filament\Merchant\Widgets\Analytics\EngagementWidget;
use App\Filament\Merchant\Widgets\Analytics\GrowthTrendsChart;
use App\Filament\Merchant\Widgets\Analytics\TopCoursesByRatingTable;
use App\Filament\Merchant\Widgets\Analytics\RecentQuizAttemptsTable;

class AnalyticsDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Analytics';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.merchant.pages.analytics-dashboard';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    protected function getHeaderWidgets(): array
    {
        return [
            KpiOverviewWidget::class,
            ContentHealthWidget::class,
            EngagementWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            GrowthTrendsChart::class,
            TopCoursesByRatingTable::class,
            RecentQuizAttemptsTable::class,
        ];
    }
}
