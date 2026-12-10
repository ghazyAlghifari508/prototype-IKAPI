<?php

use App\Http\Controllers\Cart\CartItemController;
use App\Http\Controllers\Cart\CartPageController;
use Illuminate\Support\Facades\Route;

/*
| Cart page (owner: Falih) + canonical cart mutations consumed by every add-to-cart entry point.
| See docs/backend/frontend-integration/07-cart-checkout-integration-boundary.md.
*/

Route::middleware(['auth', 'active'])
    ->get('/keranjang', [CartPageController::class, 'index'])
    ->name('cart');

Route::middleware(['auth', 'active', 'role:buyer'])->group(function (): void {
    Route::post('/keranjang/items', [CartItemController::class, 'store'])->name('cart.items.store');
    Route::delete('/keranjang/items/{book}', [CartItemController::class, 'destroy'])
        ->whereNumber('book')
        ->name('cart.items.destroy');
});
