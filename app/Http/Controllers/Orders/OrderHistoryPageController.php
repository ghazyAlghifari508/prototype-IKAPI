<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Orders\BuyerOrderHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Buyer purchase history page. Data comes from persisted orders owned by the
 * authenticated buyer; the prototype fixture is no longer used here.
 */
class OrderHistoryPageController extends Controller
{
    public function index(Request $request, BuyerOrderHistory $history): View
    {
        /** @var User $buyer */
        $buyer = $request->user();

        $status = $request->query('status');
        $data = $history->build($buyer, is_string($status) ? $status : null);

        return view('buyer.orders.index', [
            'orders' => $data['orders'],
            'counts' => $data['counts'],
            'filter' => $data['filter'],
        ]);
    }
}
