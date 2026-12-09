<?php

use App\Http\Controllers\Orders\OrderController;
use App\Http\Controllers\Orders\OrderHistoryPageController;
use App\Http\Controllers\Reviews\ReviewController;
use Illuminate\Support\Facades\Route;

/*
| Buyer purchase history (state: Ghazy, presentation: Aprila).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/pesanan', [OrderHistoryPageController::class, 'index'])
    ->name('orders');

Route::middleware(['auth', 'active', 'role:buyer'])
    ->get('/akun/pesanan/{order}', [OrderController::class, 'show'])
    ->whereNumber('order')
    ->name('orders.show');

Route::middleware(['auth', 'active', 'role:buyer'])
    ->post('/akun/pesanan/{order}/ulasan', [ReviewController::class, 'store'])
    ->whereNumber('order')
    ->name('reviews.store');
