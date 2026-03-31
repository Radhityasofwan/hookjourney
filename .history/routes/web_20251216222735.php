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
use App\Http\Controllers\Merchant\QuizExportController;
use App\Http\Controllers\Student\LessonCommentController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentReviewController;
use App\Http\Controllers\Student\ChatbotController;
use App\Http\Controllers\Merchant\ChatbotImportController;

/*
|--------------------------------------------------------------------------
| Reserved slug protection
|--------------------------------------------------------------------------
*/
Route::pattern(
    'merchant',
    '^(?!admin$|merchant$|filament$|livewire$|storage$|api$|login$)[a-z0-9-]+$'
);

Route::get('/', fn () => view('welcome'))->name('home');

/*
|--------------------------------------------------------------------------
| Fallback Login Route (keep existing behavior)
|--------------------------------------------------------------------------
*/
Route::get('/login', function () {
    return redirect()->route('filament.merchant.auth.login');
})->name('login');

/*
|--------------------------------------------------------------------------
| MERCHANT ROUTES (Authenticated utilities)
|--------------------------------------------------------------------------
| NOTE: name('merchant.') makes route names start with "merchant."
| so inside this group ->name('chatbot.kb.template') becomes
| "merchant.chatbot.kb.template"
*/
Route::middleware(['web', 'auth'])
    ->prefix('merchant')
    ->name('merchant.')
    ->group(function () {

        // QUIZ EXPORT
        Route::get('/quiz/template', [QuizExportController::class, 'downloadTemplate'])
            ->name('quiz.template');

        Route::get('/quiz/{quiz}/export-questions', [QuizExportController::class, 'exportPdfQuestions'])
            ->name('quiz.export.questions');

        Route::get('/quiz/{quiz}/export-answers', [QuizExportController::class, 'exportPdfAnswers'])
            ->name('quiz.export.answers');

        // CHATBOT KB (Template only - download)
        Route::get('/chatbot/kb/template', [ChatbotImportController::class, 'downloadTemplate'])
            ->name('chatbot.kb.template');

        // (Optional) kalau kamu masih pakai endpoint import via web (bukan Filament):
        Route::post('/chatbot/kb/import/file', [ChatbotImportController::class, 'importFile'])
            ->name('chatbot.kb.import.file');

        Route::post('/chatbot/kb/import/instant', [ChatbotImportController::class, 'importInstant'])
            ->name('chatbot.kb.import.instant');
    });

/*
|--------------------------------------------------------------------------
| Tenant Routes (Merchant Slug)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\SetMerchantContext::class])
    ->group(function () {

        // Public routes
        Route::post('/{merchant}/request-invite', [RequestInviteController::class, 'store'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->middleware('throttle:10,1')
            ->name('public.request-invite');

        Route::get('/{merchant}/invite/{token}', [InviteAcceptController::class, 'show'])
            ->name('student.invite.show');

        Route::post('/{merchant}/invite/{token}', [InviteAcceptController::class, 'submit'])
            ->name('student.invite.submit');

        Route::get('/{merchant}/manifest.webmanifest', [PwaManifestController::class, 'show'])
            ->name('student.manifest');

        Route::get('/{merchant}/login', [StudentAuthController::class, 'showLogin'])
            ->name('student.login');

        Route::post('/{merchant}/login', [StudentAuthController::class, 'login'])
            ->name('student.login.submit');

        Route::post('/{merchant}/logout', [StudentAuthController::class, 'logout'])
            ->name('student.logout');

        // Protected app routes
        Route::middleware([\App\Http\Middleware\EnsureActiveMembership::class])
            ->group(function () {

                Route::get('/{merchant}/app', [StudentAppController::class, 'home'])
                    ->name('student.app.home');

                // CHATBOT ROUTES (student side)
                Route::get('/{merchant}/app/chatbot', [ChatbotController::class, 'show'])
                    ->name('student.chatbot.show');

                Route::post('/{merchant}/app/chatbot/process', [ChatbotController::class, 'process'])
                    ->name('student.chatbot.process');

                // PROFILE
                Route::get('/{merchant}/app/profile', [StudentProfileController::class, 'edit'])
                    ->name('student.profile.edit');

                Route::post('/{merchant}/app/profile', [StudentProfileController::class, 'update'])
                    ->name('student.profile.update');

                Route::get('/{merchant}/app/course/{course}', [StudentAppController::class, 'course'])
                    ->name('student.app.course');

                Route::post('/{merchant}/app/course/{course}/review', [StudentReviewController::class, 'store'])
                    ->name('student.app.course.review');

                Route::get('/{merchant}/app/course/{course}/certificate', [StudentCertificateController::class, 'download'])
                    ->name('student.app.certificate');

                Route::get('/{merchant}/app/lesson/{lesson}', [StudentAppController::class, 'lesson'])
                    ->name('student.app.lesson');

                Route::post('/{merchant}/app/lesson/{lesson}/progress', [LessonProgressController::class, 'update'])
                    ->name('student.app.lesson.progress');

                // Comments
                Route::post('/{merchant}/app/lesson/{lesson}/comment', [LessonCommentController::class, 'store'])
                    ->name('student.app.lesson.comment.store');

                Route::post('/{merchant}/app/lesson/{lesson}/comment/{parent}/reply', [LessonCommentController::class, 'reply'])
                    ->name('student.app.lesson.comment.reply');

                Route::delete('/{merchant}/app/comment/{comment}', [LessonCommentController::class, 'destroy'])
                    ->name('student.app.lesson.comment.destroy');

                // Quiz
                Route::get('/{merchant}/app/lesson/{lesson}/quiz', [StudentQuizController::class, 'show'])
                    ->name('student.app.lesson.quiz');

                Route::post('/{merchant}/app/lesson/{lesson}/quiz/submit', [StudentQuizController::class, 'submit'])
                    ->name('student.app.lesson.quiz.submit');

                Route::get('/{merchant}/app/lesson/{lesson}/quiz/status', [StudentQuizController::class, 'status'])
                    ->name('student.app.lesson.quiz.status');
            });

        // Landing page fallback
        Route::get('/{merchant}', MerchantLandingController::class)
            ->name('student.landing');

        Route::get('/{merchant}/{slug}', [MerchantLandingController::class, 'show'])
            ->name('student.landing.page');
    });
