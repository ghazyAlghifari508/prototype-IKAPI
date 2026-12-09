<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Checkout\PrototypeCart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cart page composition (single page shared with checkout; see the B9 cart/checkout boundary doc).
 * Cart item persistence and mutations belong to Falih (B3 C-07).
 */
class CartPageController extends Controller
{
    public function index(Request $request, PrototypeCart $prototypeCart): View
    {
        /** @var User $buyer */
        $buyer = $request->user();

        return view('buyer.checkout.cart', [
            'cartBooks' => $prototypeCart->booksFor($buyer),
        ]);
    }
}
