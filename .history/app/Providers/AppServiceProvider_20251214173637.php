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
        \App\Models\MemberInvite::observe(\App\Observers\MemberInviteObserver::class);
        \App\Models\MerchantObserver::observe(\App\Observers\MerchantObserver::class);


        //
    }
}
