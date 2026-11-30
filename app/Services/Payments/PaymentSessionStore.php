<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Scoped Snap-session storage for local Sandbox development (G4).
 *
 * Uses the configured server-side cache keyed by payment id. This is not a
 * durable provider-recovery guarantee: a cache miss means "session unavailable
 * here", never "payment failed".
 */
final class PaymentSessionStore
{
    private const PREFIX = 'payment-session:';

    public function put(Payment $payment, Order $order, GatewayInitiation $initiation): void
    {
        $ttl = 900;

        if ($order->payment_expires_at !== null) {
            $seconds = CarbonImmutable::now()->diffInSeconds(CarbonImmutable::parse((string) $order->payment_expires_at), false);
            $ttl = (int) max(60, min(7200, $seconds));
        }

        Cache::put($this->key($payment), [
            'token' => $initiation->token,
            'redirect_url' => $initiation->redirectUrl,
            'merchant_reference' => $initiation->merchantReference,
            'stored_at' => CarbonImmutable::now()->toIso8601String(),
        ], $ttl);
    }

    /**
     * @return array{token: string, redirect_url: string, merchant_reference: string, stored_at: string}|null
     */
    public function get(Payment $payment): ?array
    {
        $value = Cache::get($this->key($payment));

        if (! is_array($value) || ($value['merchant_reference'] ?? null) !== $payment->merchant_reference) {
            return null;
        }

        $token = $value['token'] ?? null;
        $redirect = $value['redirect_url'] ?? null;

        if (! is_string($token) || $token === '' || ! is_string($redirect) || $redirect === '') {
            return null;
        }

        return [
            'token' => $token,
            'redirect_url' => $redirect,
            'merchant_reference' => (string) $value['merchant_reference'],
            'stored_at' => (string) ($value['stored_at'] ?? ''),
        ];
    }

    public function forget(Payment $payment): void
    {
        Cache::forget($this->key($payment));
    }

    private function key(Payment $payment): string
    {
        return self::PREFIX.$payment->id;
    }
}
