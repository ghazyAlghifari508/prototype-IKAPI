<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\PaymentController;
use Illuminate\Support\Facades\Route;

/*
| Checkout/payment domain routes (Ghazy). `POST /keranjang/checkout` is the C-09
| order-creation endpoint; the preview endpoint only produces a server quote.
| Payment initiation belongs to G3-G4.
*/

Route::middleware(['auth', 'active', 'role:buyer'])->group(function () {
    Route::post('/keranjang/checkout/preview', [CheckoutController::class, 'preview'])->name('checkout.preview');
    Route::post('/keranjang/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/keranjang/pembayaran', [PaymentController::class, 'store'])->name('payment.store');
    Route::get('/keranjang/pembayaran/{payment}', [PaymentController::class, 'show'])->name('payment.show');
});
