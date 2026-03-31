<?php

namespace App\Providers\Filament;

use App\Filament\Merchant\Pages\AnalyticsDashboard;
use App\Filament\Merchant\Pages\Branding;
use App\Http\Middleware\SetMerchantContext;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MerchantPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('merchant')
            ->path('merchant')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])

            // Auto-discover
            ->discoverResources(
                in: app_path('Filament/Merchant/Resources'),
                for: 'App\\Filament\\Merchant\\Resources'
            )
            ->discoverPages(
                in: app_path('Filament/Merchant/Pages'),
                for: 'App\\Filament\\Merchant\\Pages'
            )
            ->discoverWidgets(
                in: app_path('Filament/Merchant/Widgets'),
                for: 'App\\Filament\\Merchant\\Widgets'
            )

            // Explicit pages (biar pasti muncul di sidebar)
            ->pages([
                Dashboard::class,
                Branding::class,            // ✅ satu-satunya menu branding
                AnalyticsDashboard::class,
            ])

            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])

            /**
             * IMPORTANT:
             * - SetMerchantContext harus jalan SETELAH StartSession + AuthenticateSession
             *   supaya auth() & session() sudah siap.
             */
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,

                // ✅ setelah session & auth session siap
                SetMerchantContext::class,

                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])

            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
