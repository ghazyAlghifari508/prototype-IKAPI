<?php

use App\Http\Controllers\Reviews\ReviewHistoryPageController;
use Illuminate\Support\Facades\Route;

/*
| Buyer review history (owner: Falih).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/ulasan', [ReviewHistoryPageController::class, 'index'])
    ->name('reviews');
