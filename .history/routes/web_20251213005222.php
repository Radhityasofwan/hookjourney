<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\Student\InviteAcceptController;
use App\Http\Controllers\Student\LessonProgressController;
use App\Http\Controllers\Student\StudentAppController;
use App\Http\Controllers\Student\StudentAuthController;
use App\Http\Controllers\Student\StudentQuizController;

/*
|--------------------------------------------------------------------------
| Reserved slug protection
|--------------------------------------------------------------------------
| Karena kita memakai {merchant} sebagai slug tenant, maka kata-kata reserved
| seperti /merchant (Filament panel), /admin, dll harus dikecualikan agar
| tidak ditangkap sebagai tenant slug (yang menyebabkan 404).
|
| Pattern: hanya huruf/angka/dash dan NEGATIVE LOOKAHEAD untuk reserved words.
*/
Route::pattern(
    'merchant',
    '^(?!admin$|merchant$|filament$|livewire$|storage$|api$)[a-z0-9-]+$'
);

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Tenant (Merchant Slug) Routes
|--------------------------------------------------------------------------
| Semua route tenant dibungkus SetMerchantContext, sehingga query otomatis
| scoped ke merchant_id (via middleware/trait yang sudah kamu pasang).
*/
Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {

        // ===== Student invite-only accept =====
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show']);
        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit']);

        // ===== PWA manifest per merchant =====
        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show']);

        // ===== Landing (sementara: redirect ke login) =====
        Route::get('/{merchant}', function (\App\Models\Merchant $merchant) {
            return redirect("/{$merchant->slug}/login");
        });

        // ===== Student Auth =====
        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin']);
        Route::post('/{merchant}/login', [StudentAuthController::class, 'login']);
        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout']);

        /*
        |--------------------------------------------------------------------------
        | Student App (protected by membership)
        |--------------------------------------------------------------------------
        | Semua route di bawah ini wajib:
        | - user login
        | - terdaftar sebagai student pada merchant tsb
        | - membership aktif & belum expired
        */
        Route::middleware(['web', 'auth', 'ensure.active.membership'])
            ->group(function () {

                Route::get('/{merchant}/app', [StudentAppController::class, 'home']);
                Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course']);

                // Lesson view: dikunci oleh gating (prev lesson watch + quiz pass)
                Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->middleware(['ensure.lesson.unlocked']);

                // Progress tracking (watch full)
                Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update']);

                // Quiz JSON API (untuk student UI / curl test)
                Route::get('/{merchant}/app/lesson/{lesson}/quiz', [StudentQuizController::class, 'show']);
                Route::post('/{merchant}/app/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit']);
            });
    });
