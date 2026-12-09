<?php

use App\Http\Controllers\Cart\CartItemController;
use App\Http\Controllers\Cart\CartPageController;
use Illuminate\Support\Facades\Route;

/*
| Cart page composition (owner: Falih). The page is shared with checkout; see
| docs/backend/frontend-integration/07-cart-checkout-integration-boundary.md.
*/

Route::middleware(['auth', 'active'])
    ->get('/keranjang', [CartPageController::class, 'index'])
    ->name('cart');

/*
| C-07 cart mutations. Buyers only: the cart belongs to a buyer account, so publishers and
| administrators are refused (403) rather than silently getting an empty cart.
*/
Route::middleware(['auth', 'active', 'role:buyer'])->group(function () {
    Route::post('/keranjang/item', [CartItemController::class, 'store'])->name('cart.items.store');
    Route::delete('/keranjang/item/{bookId}', [CartItemController::class, 'destroy'])
        ->whereNumber('bookId')
        ->name('cart.items.destroy');
});
