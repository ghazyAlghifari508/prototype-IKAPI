<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Buyer purchase history page. Rows stay fixture-backed in B9; order queries belong to
 * Ghazy (state) and Aprila (presentation).
 */
class OrderHistoryPageController extends Controller
{
    public function index(): View
    {
        return view('buyer.orders.index', [
            'orders' => Fixtures::get('orders-p6')['orders'],
        ]);
    }
}
