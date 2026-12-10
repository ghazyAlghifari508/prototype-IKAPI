<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cart page composition (single page shared with checkout). Rows and amounts come from the
 * authenticated buyer's persisted cart; nothing is provisioned just by opening the page.
 */
class CartPageController extends Controller
{
    public function index(Request $request, CartService $cart): View
    {
        /** @var User $buyer */
        $buyer = $request->user();

        return view('buyer.checkout.cart', [
            'cart' => $cart->summary($buyer),
        ]);
    }
}
