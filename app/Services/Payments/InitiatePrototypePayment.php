<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Checkout\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Payments\PrototypePaymentMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Isolated demo payment attempt creation. Creates a `provider = prototype`
 * payment without contacting Midtrans and never returns a Snap session.
 */
final class InitiatePrototypePayment
{
    /**
     * @return array{payment: Payment, order: Order, session: null, resumed: bool, processing: bool}
     *
     * @throws PaymentException
     */
    public function execute(User $buyer, int $orderId, string $method): array
    {
        if (! PrototypePaymentMode::enabled()) {
            throw PaymentException::make('prototype_disabled', 404, 'Mode pembayaran simulasi tidak tersedia.');
        }

        if (! array_key_exists($method, MidtransPaymentGateway::METHOD_MAP)) {
            throw PaymentException::invalidMethod();
        }

        return DB::transaction(function () use ($buyer, $orderId, $method): array {
            $order = Order::query()
                ->where('id', $orderId)
                ->where('buyer_user_id', $buyer->id)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof Order) {
                throw PaymentException::notFound();
            }

            $this->assertPayable($order);

            if (Payment::query()->where('order_id', $order->id)->where('provider', '!=', 'prototype')->exists()) {
                throw PaymentException::inProgress([
                    'reason' => 'actual_payment_exists',
                ]);
            }

            $existing = Payment::query()
                ->where('order_id', $order->id)
                ->where('status', PaymentStatus::Pending)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existing instanceof Payment) {
                if ((string) $existing->provider !== 'prototype') {
                    throw PaymentException::inProgress([
                        'payment_id' => (int) $existing->id,
                        'reason' => 'actual_payment_exists',
                    ]);
                }

                if ((string) $existing->method === $method) {
                    return [
                        'payment' => $existing,
                        'order' => $order,
                        'session' => null,
                        'resumed' => true,
                        'processing' => false,
                    ];
                }

                $existing->status = PaymentStatus::Cancelled;
                $existing->gateway_status = 'prototype_method_changed';
                $existing->save();
            }

            $payment = $this->createAttempt($order, $method);

            return [
                'payment' => $payment,
                'order' => $order,
                'session' => null,
                'resumed' => false,
                'processing' => false,
            ];
        }, attempts: 3);
    }

    private function assertPayable(Order $order): void
    {
        if ($order->status !== OrderStatus::AwaitingPayment) {
            throw PaymentException::orderNotPayable();
        }

        if ($order->payment_expires_at !== null
            && CarbonImmutable::parse((string) $order->payment_expires_at)->isPast()) {
            throw PaymentException::orderNotPayable('Batas waktu pembayaran pesanan ini telah berakhir.');
        }

        if ((int) $order->total <= 0 || strtoupper((string) $order->currency) !== 'IDR') {
            throw PaymentException::orderNotPayable('Total pesanan tidak valid.');
        }
    }

    private function createAttempt(Order $order, string $method): Payment
    {
        $sequence = Payment::query()->where('order_id', $order->id)->count() + 1;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'PROTO-'.preg_replace('/[^A-Za-z0-9-]/', '-', (string) $order->reference)
                .'-P'.str_pad((string) ($sequence + $attempt), 2, '0', STR_PAD_LEFT);

            $payment = new Payment;
            $payment->order_id = (int) $order->id;
            $payment->provider = 'prototype';
            $payment->merchant_reference = substr($reference, 0, 64);
            $payment->method = $method;
            $payment->amount = (int) $order->total;
            $payment->currency = 'IDR';
            $payment->status = PaymentStatus::Pending;
            $payment->gateway_status = 'prototype_pending';
            $payment->expires_at = $order->payment_expires_at;

            try {
                $payment->save();

                return $payment;
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }
            }
        }

        throw PaymentException::gatewayUnavailable('Tidak dapat membuat referensi pembayaran demo.');
    }
}
