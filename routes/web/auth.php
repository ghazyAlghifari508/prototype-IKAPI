<?php

use App\Http\Controllers\Auth\EmailVerificationPageController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LoginPageController;
use App\Http\Controllers\Auth\OnboardingPageController;
use App\Http\Controllers\Auth\PasswordResetPageController;
use App\Http\Controllers\Auth\RegisterPageController;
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
});

Route::get('/verifikasi-email', [EmailVerificationPageController::class, 'show'])->name('verification.notice');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingPageController::class, 'show'])->name('onboarding');
    Route::get('/status-pendaftaran-penerbit', [StatusPageController::class, 'show'])->name('publisher.status');
});

Route::post('/masuk', [LoginController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
    ->name('login.store');

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
