<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\Student\MerchantManifestController;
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
    '^(?!admin$|merchant$|filament$|livewire$|storage$|api$)[a-z0-9-]+$'
);

Route::get('/', function () {
    return view('welcome');
});

Route::get('{merchant}/manifest.webmanifest', [MerchantManifestController::class, 'show'])
    ->name('merchant.manifest');
/*
|--------------------------------------------------------------------------
| Tenant Routes (Merchant Slug)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {

        // ===== Student invite-only accept =====
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show'])
            ->name('student.invite.show');
        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit'])
            ->name('student.invite.submit');

        // ===== PWA manifest per merchant =====
        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
            ->name('student.manifest');

        // ===== Landing per merchant =====
        Route::get('/{merchant}', function (\App\Models\Merchant $merchant) {
            return redirect()->route('student.login', ['merchant' => $merchant->slug]);
        })->name('student.landing');

        // ===== Student Auth =====
        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin'])
            ->name('student.login');
        Route::post('/{merchant}/login', [StudentAuthController::class, 'login'])
            ->name('student.login.submit');
        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout'])
            ->name('student.logout');

        // ===== Student App (protected by membership) =====
        Route::middleware([\App\Http\Middleware\EnsureActiveMembership::class])
            ->group(function () {

                Route::get('/{merchant}/app', [StudentAppController::class, 'home'])
                    ->name('student.app.home');

                Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course'])
                    ->name('student.app.course');

                Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->name('student.app.lesson');

                Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                    ->name('student.app.lesson.progress');

                // ===== Quiz API (JSON) =====
                Route::get('/{merchant}/app/lesson/{lesson}/quiz', [StudentQuizController::class, 'show'])
                    ->name('student.app.lesson.quiz');

                Route::post('/{merchant}/app/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit'])
                    ->name('student.app.lesson.quiz.submit');

                Route::get('/{merchant}/app/lesson/{lesson}/quiz/status', [StudentQuizController::class, 'status'])
                    ->name('student.app.lesson.quiz.status');
            });
    });
