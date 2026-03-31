<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ===== Student invite-only accept =====
use App\Http\Controllers\Student\InviteAcceptController;

Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show']);
        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit']);
    });


// ===== PWA manifest per merchant =====
use App\Http\Controllers\PwaManifestController;

Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
    ->middleware([\App\Http\Middleware\SetMerchantContext::class]);


// ===== Student routes (PWA shell) =====
use App\Http\Controllers\Student\StudentAuthController;
use App\Http\Controllers\Student\StudentAppController;
use App\Http\Controllers\Student\LessonProgressController;

Route::middleware([\App\Http\Middleware\SetMerchantContext::class])->group(function () {

    // landing minimal (sementara)
    Route::get('/{merchant}', function (\App\Models\Merchant $merchant) {
        return redirect("/{$merchant->slug}/login");
    });

    // auth student
    Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin']);
    Route::post('/{merchant}/login', [StudentAuthController::class, 'login']);
    Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout']);

    // student app (protected)
    Route::middleware([\App\Http\Middleware\EnsureActiveMembership::class])->group(function () {
        Route::get('/{merchant}/app', [StudentAppController::class, 'home']);
        Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course']);
        Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson']);
        Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update']);
    });
});

