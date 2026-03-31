<?php

namespace App\Providers;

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
        // MemberInvite lifecycle (issue/send/accept hooks, dll)
        if (class_exists(\App\Models\MemberInvite::class) && class_exists(\App\Observers\MemberInviteObserver::class)) {
            \App\Models\MemberInvite::observe(\App\Observers\MemberInviteObserver::class);
        }

        /**
         * OPTIONAL (recommended kalau kamu sudah buat):
         * Seed default packages (basic/intermediate/pro) saat merchant dibuat.
         * Supaya dropdown paket tidak kosong.
         *
         * NOTE: aman karena pakai class_exists.
         */
        if (class_exists(\App\Models\Merchant::class) && class_exists(\App\Observers\MerchantObserver::class)) {
            \App\Models\Merchant::observe(\App\Observers\MerchantObserver::class);
        }
    }
}
