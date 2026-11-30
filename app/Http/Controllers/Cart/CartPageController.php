<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Cart page composition (single page shared with checkout; see the B9 cart/checkout boundary doc).
 * Cart item persistence and mutations belong to Falih (B3 C-07).
 */
class CartPageController extends Controller
{
    public function index(): View
    {
        return view('buyer.checkout.cart');
    }
}
