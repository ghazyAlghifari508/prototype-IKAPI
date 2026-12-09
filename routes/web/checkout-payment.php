<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\PaymentController;
use App\Http\Controllers\Payment\WebhookController;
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
    Route::post('/keranjang/pembayaran/{payment}/refresh', [PaymentController::class, 'refresh'])
        ->middleware('throttle:6,1')
        ->name('payment.refresh');
    Route::post('/keranjang/pembayaran/{payment}/simulasi-selesai', [PaymentController::class, 'completePrototype'])
        ->middleware('throttle:12,1')
        ->name('payment.prototype.complete');
});

// Provider webhook: no buyer session, authenticated by signature + Status API.
Route::post('/webhooks/midtrans', [WebhookController::class, 'handle'])->name('webhooks.midtrans');
