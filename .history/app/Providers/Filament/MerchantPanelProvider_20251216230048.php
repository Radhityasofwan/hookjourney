<?php

namespace App\Providers\Filament;

use App\Http\Middleware\SetMerchantContext;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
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
            /**
             * PANEL MERCHANT (Tenant)
             */
            ->id('merchant')
            ->path('merchant')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])

            /**
             * ✅ Sidebar Group Ordering (paling stabil dari panel)
             * Urutan group di sidebar mengikuti array ini.
             * Pastikan Resource kamu memakai navigationGroup yang sama persis.
             */
            ->navigationGroups([
                NavigationGroup::make()->label('Course')->collapsed(false),
                NavigationGroup::make()->label('AI Assistant')->collapsed(false),
                NavigationGroup::make()->label('Marketing')->collapsed(false),
                NavigationGroup::make()->label('Analytics')->collapsed(false),
                NavigationGroup::make()->label('Settings')->collapsed(false),
            ])

            // Resource khusus Merchant (PackageResource, MembershipResource, dll)
            ->discoverResources(in: app_path('Filament/Merchant/Resources'), for: 'App\\Filament\\Merchant\\Resources')
            ->discoverPages(in: app_path('Filament/Merchant/Pages'), for: 'App\\Filament\\Merchant\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Merchant/Widgets'), for: 'App\\Filament\\Merchant\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])

            /**
             * Middleware Pipeline
             */
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,

                // [CRITICAL] Middleware untuk set scope Tenant
                SetMerchantContext::class,

                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
