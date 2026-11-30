<?php

use App\Http\Controllers\Cart\CartPageController;
use Illuminate\Support\Facades\Route;

/*
| Cart page composition (owner: Falih). The page is shared with checkout; see
| docs/backend/frontend-integration/07-cart-checkout-integration-boundary.md.
*/

Route::middleware(['auth', 'active'])
    ->get('/keranjang', [CartPageController::class, 'index'])
    ->name('cart');
