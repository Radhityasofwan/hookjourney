<?php

use Illuminate\Support\Facades\Route;

use App\Models\Merchant;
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

/*
|--------------------------------------------------------------------------
| Route model binding for tenant slug -> Merchant model
|--------------------------------------------------------------------------
*/
Route::bind('merchant', function ($value) {
    if ($value instanceof Merchant) {
        return $value;
    }

    return Merchant::query()->where('slug', (string) $value)->firstOrFail();
});

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Tenant (Merchant Slug) Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['merchant.context'])
    ->group(function () {

        // ===== Student invite-only accept =====
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show'])
            ->name('tenant.invite.show');
        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit'])
            ->name('tenant.invite.submit');

        // ===== PWA manifest per merchant =====
        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
            ->name('tenant.manifest');

        // ===== Landing (sementara: redirect ke login) =====
        Route::get('/{merchant}', function (Merchant $merchant) {
            return redirect("/{$merchant->slug}/login");
        })->name('tenant.landing');

        // ===== Student Auth =====
        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin'])
            ->name('tenant.login');
        Route::post('/{merchant}/login', [StudentAuthController::class, 'login'])
            ->name('tenant.login.submit');
        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout'])
            ->name('tenant.logout');

        // ===== Student App (protected by membership) =====
        Route::middleware(['ensure.active.membership'])
            ->group(function () {

                Route::get('/{merchant}/app', [StudentAppController::class, 'home'])
                    ->name('tenant.app.home');

                Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course'])
                    ->name('tenant.app.course');

                Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->name('tenant.app.lesson');

                Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                    ->name('tenant.app.lesson.progress');

                // ✅ QUIZ routes ikut membership guard yang sama
                Route::get('/{merchant}/app/lesson/{lesson}/quiz', [StudentQuizController::class, 'show'])
                    ->name('tenant.app.lesson.quiz.show');

                Route::post('/{merchant}/app/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit'])
                    ->name('tenant.app.lesson.quiz.submit');
            });
    });
