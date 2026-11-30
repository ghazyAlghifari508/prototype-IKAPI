<?php

use App\Http\Controllers\Orders\OrderHistoryPageController;
use Illuminate\Support\Facades\Route;

/*
| Buyer purchase history (state: Ghazy, presentation: Aprila).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/pesanan', [OrderHistoryPageController::class, 'index'])
    ->name('orders');
