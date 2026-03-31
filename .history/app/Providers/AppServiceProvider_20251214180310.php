<?php

namespace App\Providers;

use App\Models\Merchant;
use App\Models\MemberInvite;
use App\Observers\MerchantObserver;
use App\Observers\MemberInviteObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. Merchant Observer (WAJIB)
        // Menangani pembuatan otomatis paket Basic/Intermediate/Pro saat Merchant baru dibuat.
        // Cek class_exists untuk keamanan jika file belum ter-load sempurna di autoloader.
        if (class_exists(Merchant::class) && class_exists(MerchantObserver::class)) {
            Merchant::observe(MerchantObserver::class);
        }

        // 2. Member Invite Observer (Opsional/Existing)
        // Menangani pengiriman email invite atau validasi token.
        if (class_exists(MemberInvite::class) && class_exists(MemberInviteObserver::class)) {
            MemberInvite::observe(MemberInviteObserver::class);
        }
    }
}