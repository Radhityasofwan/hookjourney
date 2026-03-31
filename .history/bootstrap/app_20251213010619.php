<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        /**
         * FIX: Laravel auth middleware default-nya akan redirect ke route('login').
         * Di sistem kamu login ada di /{merchant}/login (multi-tenant),
         * jadi kita override agar guest diarahkan ke login tenant.
         */
        $middleware->redirectGuestsTo(function (Request $request) {
            $merchant = $request->route('merchant');

            // jika route param merchant adalah string (slug)
            if (is_string($merchant) && $merchant !== '') {
                return "/{$merchant}/login";
            }

            // jika route param merchant adalah model (route-model binding)
            if (is_object($merchant) && method_exists($merchant, 'getAttribute')) {
                $slug = $merchant->getAttribute('slug');
                if (is_string($slug) && $slug !== '') {
                    return "/{$slug}/login";
                }
            }

            // fallback
            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
