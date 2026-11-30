<?php

use App\Http\Controllers\Auth\PublisherAuthAliasController;
use App\Http\Controllers\Publisher\BookPageController;
use App\Http\Controllers\Publisher\DashboardController;
use App\Http\Controllers\Publisher\FinancePageController;
use App\Http\Controllers\Publisher\InvoicePageController;
use App\Http\Controllers\Publisher\OrderPageController;
use App\Http\Controllers\Publisher\ProfileSettingsPageController;
use App\Http\Controllers\Publisher\ReviewPageController;
use Illuminate\Support\Facades\Route;

/*
| Publisher portal (owner: Dimas; invoice: Devina/Dimas). Prefix, names, middleware and URL
| parameters are identical to the former single PublisherController.
*/

Route::prefix('penerbit')->name('publisher.')->group(function () {
    Route::middleware(['auth', 'role:publisher', 'publisher.approved'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/buku', [BookPageController::class, 'index'])->name('books');
        Route::get('/pesanan', [OrderPageController::class, 'index'])->name('orders');
        Route::get('/keuangan', [FinancePageController::class, 'index'])->name('payouts');
        Route::get('/ulasan', [ReviewPageController::class, 'index'])->name('reviews');
        Route::get('/pengaturan', [ProfileSettingsPageController::class, 'index'])->name('settings');
        Route::get('/invoice/{order?}', [InvoicePageController::class, 'show'])->name('invoice');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [PublisherAuthAliasController::class, 'login'])->name('login');
        Route::get('/daftar', [PublisherAuthAliasController::class, 'register'])->name('register');
    });
});
