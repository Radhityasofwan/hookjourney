<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;

use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\Public\MerchantLandingController;
use App\Http\Controllers\Public\RequestInviteController;
use App\Http\Controllers\Student\InviteAcceptController;
use App\Http\Controllers\Student\LessonProgressController;
use App\Http\Controllers\Student\StudentAppController;
use App\Http\Controllers\Student\StudentAuthController;
use App\Http\Controllers\Student\StudentQuizController;
use App\Http\Controllers\Student\StudentCertificateController;
use App\Http\Controllers\Merchant\QuizExportController; // [NEW] Controller Export

/*
|--------------------------------------------------------------------------
| Reserved slug protection
|--------------------------------------------------------------------------
*/
Route::pattern(
    'merchant',
    '^(?!admin$|merchant$|filament$|livewire$|storage$|api$)[a-z0-9-]+$'
);

Route::get('/', fn () => view('welcome'))->name('home');

// --- MERCHANT ROUTES (Authenticated but specific export actions) ---
// Perlu diproteksi agar hanya merchant login yang bisa akses
Route::middleware(['web', 'auth']) // Asumsi auth default untuk merchant panel
    ->prefix('merchant')
    ->name('merchant.')
    ->group(function () {
        Route::get('/quiz/template', [QuizExportController::class, 'downloadTemplate'])
            ->name('quiz.template');

        Route::get('/quiz/{quiz}/export-questions', [QuizExportController::class, 'exportPdfQuestions'])
            ->name('quiz.export.questions');

        Route::get('/quiz/{quiz}/export-answers', [QuizExportController::class, 'exportPdfAnswers'])
            ->name('quiz.export.answers');
    });

/*
|--------------------------------------------------------------------------
| Tenant Routes (Merchant Slug)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {

        // --- 1. Specific Public Routes (High Priority) ---
        // Route ini harus didefinisikan DI ATAS catch-all landing page
        // agar tidak dianggap sebagai "slug" halaman.

        /**
         * Public Request Invite
         * POST: /{merchant}/request-invite
         */
        Route::post('/{merchant}/request-invite', [RequestInviteController::class, 'store'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->middleware('throttle:10,1')
            ->name('public.request-invite');

        /**
         * Invite-only accept
         */
        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show'])
            ->name('student.invite.show');

        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit'])
            ->name('student.invite.submit');

        /**
         * PWA manifest per merchant
         */
        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
            ->name('student.manifest');

        /**
         * Student Auth
         */
        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin'])
            ->name('student.login');

        Route::post('/{merchant}/login', [StudentAuthController::class, 'login'])
            ->name('student.login.submit');

        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout'])
            ->name('student.logout');

        // --- 2. Protected App Routes ---

        Route::middleware([\App\Http\Middleware\EnsureActiveMembership::class])
            ->group(function () {

                Route::get('/{merchant}/app', [StudentAppController::class, 'home'])
                    ->name('student.app.home');

                Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course'])
                    ->name('student.app.course');

                // [NEW] Download Sertifikat
                Route::get('/{merchant}/app/course/{course}/certificate', [StudentCertificateController::class, 'download'])
                    ->name('student.app.certificate');

                Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->name('student.app.lesson');

                Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                    ->name('student.app.lesson.progress');

                // Quiz API (JSON)
                Route::get('/{merchant}/app/lesson/{lesson}/quiz', [StudentQuizController::class, 'show'])
                    ->name('student.app.lesson.quiz');

                Route::post('/{merchant}/app/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit'])
                    ->name('student.app.lesson.quiz.submit');

                Route::get('/{merchant}/app/lesson/{lesson}/quiz/status', [StudentQuizController::class, 'status'])
                    ->name('student.app.lesson.quiz.status');
            });

        // --- 3. Landing Pages (Low Priority / Catch-All) ---
        // Diletakkan paling bawah sebagai "Fallback" untuk menangani halaman landing.

        /**
         * Public Home Page (/{merchant})
         * Menggunakan __invoke (single action controller)
         */
        Route::get('/{merchant}', MerchantLandingController::class)
            ->name('student.landing');

        /**
         * Dynamic Custom Landing Page (/{merchant}/{slug})
         * Menangani halaman promo/tambahan yang dibuat di builder.
         * Contoh: /kelas-kopi/promo-spesial
         */
        Route::get('/{merchant}/{slug}', [MerchantLandingController::class, 'show'])
            ->name('student.landing.page');
    });