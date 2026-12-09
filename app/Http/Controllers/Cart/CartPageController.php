<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Support\Cart\CartOperations;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cart page composition (single page shared with checkout; see the B9 cart/checkout boundary doc).
 * The cart lines come from the persisted cart (C-07); mutations live in CartItemController.
 */
class CartPageController extends Controller
{
    public function index(Request $request, CartOperations $cart): View
    {
        return view('buyer.checkout.cart', [
            'cart' => $cart->view($request->user()),
        ]);
    }
}
