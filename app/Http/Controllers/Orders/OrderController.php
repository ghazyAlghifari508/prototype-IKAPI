<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Orders\BuyerOrderQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function show(Request $request, int $order, BuyerOrderQuery $query): View|JsonResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();

        $data = $query->find($buyer, $order);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'data' => $data,
            ]);
        }

        return view('buyer.orders.show', [
            'order' => $data,
        ]);
    }
}
