<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\DirectApplicationController;
use App\Http\Controllers\Api\LetterCheckController;
use App\Http\Controllers\Api\PassController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TravelTimeController;
use App\Http\Controllers\Api\VacancyStatsController;
use App\Http\Controllers\Api\VacancySubmissionController;
use App\Http\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\Facades\Route;

Route::get('/companies', [CompanyController::class, 'index']);
Route::get('/site', fn () => ['data' => [
    ...collect(config('site'))->only(['company_name', 'kvk', 'vat_number', 'address', 'email']),
    'stagepas_enabled' => config('services.stagepas.enabled'),
    'pass_price' =>config('services.stagepas.price'),
    'checks_per_pass' => config('services.anthropic.checks_per_pass'),
    'bundle' => ['size' => config('services.stagepas.bundle_size'), 'price' => config('services.stagepas.bundle_price')],
]]);
Route::get('/companies/{company:slug}/reviews', [ReviewController::class, 'index']);

// Mollie meldt hier dat een betaling veranderde (status halen we zelf op bij Mollie)
Route::post('/mollie/webhook', [PassController::class, 'webhook'])->name('mollie.webhook');

// Afmelden voor een stage-alert vanuit de mail (ondertekende link, zonder inloggen)
Route::get('/alerts/{alert}/unsubscribe', [AlertController::class, 'unsubscribe'])->name('alerts.unsubscribe')->middleware('signed');
Route::post('/alerts/{alert}/unsubscribe', [AlertController::class, 'unsubscribe'])->middleware('signed');

// Bekeken / doorgeklikt tellen per vacature (anoniem, zonder cookies)
Route::post('/vacancies/{vacancy}/stats', [VacancyStatsController::class, 'store'])->middleware('throttle:120,1');

// Reistijd (vertrekpunt komt van de student; niet opgeslagen)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/geocode', [TravelTimeController::class, 'geocode']);
    Route::get('/travel-times', [TravelTimeController::class, 'index']);
});

// Link uit de bevestigingsmail (ondertekend, werkt zonder inloggen)
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('verification.api');

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
    Route::delete('/account', [AuthController::class, 'destroy'])->middleware('throttle:5,1');

    Route::get('/applications', [ApplicationController::class, 'index']);
    Route::put('/applications/{vacancy}', [ApplicationController::class, 'update']);
    Route::delete('/applications/{vacancy}', [ApplicationController::class, 'destroy']);

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/companies/{company:slug}/reports', [ReportController::class, 'company']);
        Route::post('/vacancies/{vacancy}/reports', [ReportController::class, 'vacancy']);
    });

    // Gevolgen buiten de site (mail naar bedrijven, betalen): eerst e-mailadres bevestigen
    Route::middleware(['throttle:10,1', EnsureEmailIsVerified::class])->group(function () {
        Route::post('/vacancy-submissions', [VacancySubmissionController::class, 'store']);
        Route::post('/vacancies/{vacancy}/apply', [DirectApplicationController::class, 'store']);
        Route::post('/pass/checkout', [PassController::class, 'checkout']);
    });
    Route::post('/pass/sync', [PassController::class, 'sync'])->middleware('throttle:10,1');
    Route::get('/letter-checks', [LetterCheckController::class, 'index']);
    Route::get('/vacancies/{vacancy}/letter-check', [LetterCheckController::class, 'show']);
    Route::post('/vacancies/{vacancy}/letter-check', [LetterCheckController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/travel-area', [TravelTimeController::class, 'area'])->middleware('throttle:30,1');
    Route::get('/alerts', [AlertController::class, 'index']);
    Route::post('/alerts', [AlertController::class, 'store'])->middleware(EnsureEmailIsVerified::class);
    Route::delete('/alerts/{alert}', [AlertController::class, 'destroy']);

    Route::put('/companies/{company:slug}/review', [ReviewController::class, 'update'])->middleware(EnsureEmailIsVerified::class);
    Route::delete('/companies/{company:slug}/review', [ReviewController::class, 'destroy']);
});
