<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ✅ Middleware aliases (dipakai di routes/web.php)
        $middleware->alias([
            'ensure.active.membership' => \App\Http\Middleware\EnsureActiveMembership::class,
            'ensure.lesson.unlocked'   => \App\Http\Middleware\EnsureLessonUnlocked::class,
        ]);

        // Kalau nanti kamu butuh menambah middleware global/web group,
        // tambahkan di sini (biarkan kosong untuk saat ini biar stabil).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
