<?php

use App\Http\Controllers\Reviews\ReviewController;
use App\Http\Controllers\Reviews\ReviewHistoryPageController;
use Illuminate\Support\Facades\Route;

/*
| Buyer review history (owner: Falih).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/ulasan', [ReviewHistoryPageController::class, 'index'])
    ->name('reviews');

/*
| C-19 review operations. Writing needs an active entitlement (checked in the controller); editing and
| deleting only reach the signed-in buyer's own review.
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/akun/ulasan/{book}', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/akun/ulasan/{review}', [ReviewController::class, 'update'])
        ->whereNumber('review')
        ->name('reviews.update');
    Route::delete('/akun/ulasan/{review}', [ReviewController::class, 'destroy'])
        ->whereNumber('review')
        ->name('reviews.destroy');
});
