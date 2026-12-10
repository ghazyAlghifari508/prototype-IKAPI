<?php

use App\Http\Controllers\Auth\PublisherAuthAliasController;
use App\Http\Controllers\Publisher\BankAccountController;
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
        Route::post('/buku', [BookPageController::class, 'store'])->name('books.store');
        Route::put('/buku/{book}', [BookPageController::class, 'update'])->name('books.update');
        Route::post('/buku/{book}/terbitkan', [BookPageController::class, 'publish'])->name('books.publish');
        Route::post('/buku/{book}/tarik', [BookPageController::class, 'unpublish'])->name('books.unpublish');
        Route::get('/pesanan', [OrderPageController::class, 'index'])->name('orders');
        Route::get('/keuangan', [FinancePageController::class, 'index'])->name('payouts');
        Route::post('/keuangan/pencairan', [FinancePageController::class, 'requestWithdrawal'])->name('payouts.store');
        Route::post('/keuangan/rekening', [BankAccountController::class, 'store'])->name('bank-accounts.store');
        Route::put('/keuangan/rekening/{bankAccount}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
        Route::delete('/keuangan/rekening/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
        Route::get('/ulasan', [ReviewPageController::class, 'index'])->name('reviews');
        Route::post('/ulasan/{review}/balas', [ReviewPageController::class, 'reply'])->name('reviews.reply');
        Route::get('/pengaturan', [ProfileSettingsPageController::class, 'index'])->name('settings');
        Route::put('/pengaturan', [ProfileSettingsPageController::class, 'update'])->name('settings.update');
        Route::get('/invoice/{order?}', [InvoicePageController::class, 'show'])->name('invoice');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [PublisherAuthAliasController::class, 'login'])->name('login');
        Route::get('/daftar', [PublisherAuthAliasController::class, 'register'])->name('register');
    });
});
