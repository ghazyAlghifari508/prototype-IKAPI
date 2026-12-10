<?php

namespace App\Http\Controllers\Checkout;

use App\Exceptions\Checkout\PaymentException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\InitiatePaymentRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\Orders\BuyerOrderQuery;
use App\Services\Payments\CompletePrototypePayment;
use App\Services\Payments\InitiatePayment;
use App\Services\Payments\InitiatePrototypePayment;
use App\Services\Payments\PaymentSessionStore;
use App\Services\Payments\RefreshPaymentStatus;
use App\Support\Payments\PrototypePaymentMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function store(
        InitiatePaymentRequest $request,
        InitiatePayment $initiate,
        InitiatePrototypePayment $prototype,
    ): JsonResponse {
        /** @var User $buyer */
        $buyer = $request->user();
        $isPrototype = PrototypePaymentMode::enabled();

        try {
            $outcome = ($isPrototype ? $prototype : $initiate)->execute(
                $buyer,
                (int) $request->validated('order_id'),
                (string) $request->validated('method'),
            );
        } catch (PaymentException $exception) {
            return $this->error($exception);
        }

        $payment = $outcome['payment'];
        $order = $outcome['order'];
        $session = $outcome['session'];

        return response()->json([
            'ok' => true,
            'data' => [
                'payment_id' => (int) $payment->id,
                'order_id' => (int) $order->id,
                'order_reference' => (string) $order->reference,
                'merchant_reference' => (string) $payment->merchant_reference,
                'method' => (string) $payment->method,
                'status' => $payment->status->value,
                'amount' => (int) $payment->amount,
                'currency' => (string) $payment->currency,
                'order_payment_expires_at' => $this->iso($order->payment_expires_at),
                'expires_at' => $this->iso($payment->expires_at),
                'server_time' => now()->toIso8601String(),
                'payment_mode' => $isPrototype ? 'prototype' : 'midtrans',
                'resumed' => $outcome['resumed'],
                'processing' => $outcome['processing'],
                'session' => [
                    'available' => $session !== null,
                    'token' => $session['token'] ?? null,
                    'redirect_url' => $session['redirect_url'] ?? null,
                ],
            ],
        ], $outcome['processing'] ? 202 : 200);
    }

    public function completePrototype(
        Request $request,
        Payment $payment,
        CompletePrototypePayment $complete,
    ): JsonResponse {
        /** @var User $buyer */
        $buyer = $request->user();

        try {
            $result = $complete->execute($buyer, (int) $payment->id);
        } catch (PaymentException $exception) {
            return $this->error($exception);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Pembayaran demo telah selesai.',
            'data' => $result,
        ]);
    }

    public function show(Payment $payment, PaymentSessionStore $sessions, BuyerOrderQuery $orders): JsonResponse
    {
        Gate::authorize('view', $payment);

        $order = $payment->order;
        $session = $orders->sessionResumable($order, $payment) ? $sessions->get($payment) : null;

        return response()->json([
            'ok' => true,
            'data' => [
                'payment_id' => (int) $payment->id,
                'order_id' => (int) $payment->order_id,
                'order_reference' => (string) $order->reference,
                'merchant_reference' => (string) $payment->merchant_reference,
                'method' => (string) $payment->method,
                'amount' => (int) $payment->amount,
                'subtotal' => (int) $order->subtotal,
                'service_fee' => (int) $order->service_fee,
                'currency' => (string) $payment->currency,
                'payment_status' => $payment->status->value,
                'order_status' => $order->status->value,
                'order_payment_expires_at' => $this->iso($order->payment_expires_at),
                'expires_at' => $this->iso($payment->expires_at),
                'server_time' => now()->toIso8601String(),
                'session_availability' => $session !== null,
                'session' => [
                    'available' => $session !== null,
                    'token' => $session['token'] ?? null,
                    'redirect_url' => $session['redirect_url'] ?? null,
                ],
            ],
        ]);
    }

    public function refresh(Payment $payment, RefreshPaymentStatus $refresh, PaymentSessionStore $sessions, BuyerOrderQuery $orders): JsonResponse
    {
        Gate::authorize('view', $payment);

        try {
            $outcome = $refresh->refresh($payment);
        } catch (PaymentGatewayException $exception) {
            $code = match ($exception->errorCode) {
                'status_not_found' => 'status_pending',
                'invalid_order' => 'payment_not_reconcilable',
                default => 'gateway_unavailable',
            };

            return response()->json([
                'ok' => false,
                'code' => $code,
                'message' => 'Status pembayaran belum dapat diverifikasi saat ini.',
                'details' => [],
            ], in_array($code, ['status_pending', 'payment_not_reconcilable'], true) ? 409 : 503);
        }

        $payment->refresh();
        $order = $payment->order;
        $session = $orders->sessionResumable($order, $payment) ? $sessions->get($payment) : null;

        return response()->json([
            'ok' => true,
            'data' => [
                'payment_id' => (int) $payment->id,
                'order_id' => (int) $payment->order_id,
                'order_reference' => (string) $order->reference,
                'merchant_reference' => (string) $payment->merchant_reference,
                'method' => (string) $payment->method,
                'amount' => (int) $payment->amount,
                'subtotal' => (int) $order->subtotal,
                'service_fee' => (int) $order->service_fee,
                'currency' => (string) $payment->currency,
                'payment_status' => $payment->status->value,
                'order_status' => $order->status->value,
                'gateway_status' => $payment->gateway_status,
                'last_verified_at' => $this->iso($payment->last_verified_at),
                'order_payment_expires_at' => $this->iso($order->payment_expires_at),
                'expires_at' => $this->iso($payment->expires_at),
                'server_time' => now()->toIso8601String(),
                'session_availability' => $session !== null,
                'session' => [
                    'available' => $session !== null,
                    'token' => $session['token'] ?? null,
                    'redirect_url' => $session['redirect_url'] ?? null,
                ],
                'processing_outcome' => $outcome['outcome'],
                'deferred' => $outcome['deferred'],
            ],
        ]);
    }

    private function error(PaymentException $exception): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => $exception->errorCode,
            'message' => $exception->getMessage(),
            'details' => $exception->details,
        ], $exception->status);
    }

    private function iso(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->toIso8601String();
    }
}
