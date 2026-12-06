<?php

use App\Http\Controllers\Auth\EmailVerificationPageController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAccountLinkController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\IkapiMemberSearchController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LoginPageController;
use App\Http\Controllers\Auth\OnboardingPageController;
use App\Http\Controllers\Auth\PasswordResetPageController;
use App\Http\Controllers\Auth\PublisherRegisterController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegisterPageController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Publisher\StatusPageController;
use Illuminate\Support\Facades\Route;

/*
| Authentication pages and the shared B6 session endpoints (owner: Fadli).
| Middleware per route is preserved exactly; only the page handlers moved to domain controllers.
*/

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginPageController::class, 'show'])->name('login');
    Route::get('/daftar', [RegisterPageController::class, 'show'])->name('register');
    Route::get('/lupa-kata-sandi', [PasswordResetPageController::class, 'show'])->name('password.request');

    // Password recovery: request the link by email, then set a new password from the emailed link.
    Route::post('/lupa-kata-sandi', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [ResetPasswordController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{20,100}')
        ->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');

    // Registration submit endpoints (UC-01 buyer, UC-28 publisher) + member-number suggestions for the form.
    Route::post('/daftar', [RegisterController::class, 'storeBuyer'])
        ->middleware('throttle:register')
        ->name('register.store');
    Route::post('/daftar/penerbit', [PublisherRegisterController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.publisher.store');
    // Google sign-in / sign-up for buyers (OAuth authorization-code flow).
    Route::get('/masuk/google', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:oauth')
        ->name('login.google');
    Route::get('/masuk/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:oauth')
        ->name('login.google.callback');
    // Existing email/password account + Google: confirm with the account password before connecting.
    Route::get('/masuk/google/hubungkan', [GoogleAccountLinkController::class, 'show'])
        ->name('login.google.link');
    Route::post('/masuk/google/hubungkan', [GoogleAccountLinkController::class, 'store'])
        ->middleware('throttle:google-link')
        ->name('login.google.link.store');
    Route::get('/anggota-ikapi/saran', IkapiMemberSearchController::class)
        ->middleware('throttle:ikapi-members')
        ->name('ikapi-members.search');
});

Route::get('/verifikasi-email', [EmailVerificationPageController::class, 'show'])->name('verification.notice');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingPageController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingPageController::class, 'store'])->name('onboarding.store');
    Route::get('/status-pendaftaran-penerbit', [StatusPageController::class, 'show'])->name('publisher.status');
});

Route::post('/masuk', [LoginController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
    ->name('login.store');

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
