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
*/
Route::pattern(
    'merchant',
    '^(?!admin$|merchant$|filament$|livewire$|storage$|api$|up$)[a-z0-9-]+$'
);

Route::get('/', fn () => view('welcome'))->name('home');

/**
 * Safety route: beberapa komponen Laravel kadang butuh route name "login".
 * Ini tidak dipakai untuk tenant, hanya fallback agar tidak error.
 */
Route::get('/login', fn () => redirect('/'))->name('login');

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {

        // ===== Student invite-only accept =====
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show'])
            ->name('tenant.invite.show');
        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit'])
            ->name('tenant.invite.submit');

        // ===== PWA manifest per merchant =====
        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
            ->name('tenant.manifest');

        // ===== Landing (redirect ke login tenant) =====
        Route::get('/{merchant}', function (\App\Models\Merchant $merchant) {
            return redirect("/{$merchant->slug}/login");
        })->name('tenant.landing');

        // ===== Student Auth =====
        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin'])
            ->name('tenant.login');
        Route::post('/{merchant}/login', [StudentAuthController::class, 'login'])
            ->name('tenant.login.submit');
        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout'])
            ->name('tenant.logout');

        // ===== Student App (protected by auth + active membership) =====
        Route::middleware(['auth', \App\Http\Middleware\EnsureActiveMembership::class])
            ->prefix('{merchant}/app')
            ->group(function () {

                Route::get('/', [StudentAppController::class, 'home'])->name('student.app.home');

                Route::get('/course/{course}', [StudentAppController::class, 'course'])
                    ->name('student.app.course');

                Route::get('/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->name('student.app.lesson');

                Route::post('/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                    ->name('student.lesson.progress');

                // ===== Quiz (JSON) =====
                Route::get('/lesson/{lesson}/quiz', [StudentQuizController::class, 'show'])
                    ->name('student.lesson.quiz.show');

                Route::post('/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit'])
                    ->name('student.lesson.quiz.submit');
            });
    
            Route::get('/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                ->middleware(\App\Http\Middleware\EnsureLessonQuizGate::class);

            Route::post('/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                ->middleware(\App\Http\Middleware\EnsureLessonQuizGate::class);

    });
