<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Services\Payments\ProcessPaymentNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handle(Request $request, ProcessPaymentNotification $processor): JsonResponse
    {
        $payload = $request->json()->all();

        if ($payload === []) {
            return response()->json(['ok' => false, 'outcome' => 'invalid_payload'], 400);
        }

        $result = $processor->handle($payload);

        return response()->json($result['body'], $result['status']);
    }
}
