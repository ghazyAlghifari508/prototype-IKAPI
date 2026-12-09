<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Checkout\PaymentException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * C-10 payment initiation (G4).
 *
 * Phase A reserves one pending attempt inside a short order-locked transaction.
 * Phase B calls the gateway after the commit. Phase C stores the session in the
 * scoped cache. Later requests resume the existing attempt and never issue a
 * second gateway creation for the same attempt.
 */
final class InitiatePayment
{
    private const MAX_REFERENCE_LENGTH = 50;

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PaymentSessionStore $sessions,
    ) {}

    /**
     * @return array{payment: Payment, order: Order, session: array<string, string>|null, resumed: bool, processing: bool}
     *
     * @throws PaymentException
     */
    public function execute(User $buyer, int $orderId, string $method): array
    {
        if (! array_key_exists($method, MidtransPaymentGateway::METHOD_MAP)) {
            throw PaymentException::invalidMethod();
        }

        $reservation = DB::transaction(function () use ($buyer, $orderId, $method): array {
            $order = Order::query()
                ->where('id', $orderId)
                ->where('buyer_user_id', $buyer->id)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof Order) {
                throw PaymentException::notFound();
            }

            $this->assertPayable($order);

            $existing = Payment::query()
                ->where('order_id', $order->id)
                ->where('status', PaymentStatus::Pending)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existing instanceof Payment) {
                if (in_array((string) $existing->gateway_status, ['settlement', 'capture'], true)) {
                    throw PaymentException::make('awaiting_finalization', 409, 'Pembayaran sudah diterima dan sedang menunggu penyelesaian pesanan.');
                }

                if ($existing->method !== $method) {
                    throw PaymentException::inProgress([
                        'payment_id' => (int) $existing->id,
                        'existing_method' => (string) $existing->method,
                        'session_available' => $this->sessions->get($existing) !== null,
                    ]);
                }

                return ['payment' => $existing, 'order' => $order, 'creator' => false];
            }

            $paid = Payment::query()
                ->where('order_id', $order->id)
                ->where('status', PaymentStatus::Paid)
                ->exists();

            if ($paid) {
                throw PaymentException::orderNotPayable('Pesanan ini sudah dibayar.');
            }

            return ['payment' => $this->createAttempt($order, $method), 'order' => $order, 'creator' => true];
        }, attempts: 3);

        $payment = $reservation['payment'];
        $order = $reservation['order'];

        if (! $reservation['creator']) {
            $session = $this->sessions->get($payment);

            return [
                'payment' => $payment,
                'order' => $order,
                'session' => $session,
                'resumed' => true,
                'processing' => $session === null,
            ];
        }

        try {
            $initiation = $this->gateway->initiate($order, (string) $payment->merchant_reference, $method);
        } catch (PaymentGatewayException $exception) {
            if (in_array($exception->errorCode, ['unknown_outcome', 'provider_unavailable', 'rate_limited', 'duplicate_reference'], true)) {
                return [
                    'payment' => $payment->refresh(),
                    'order' => $order,
                    'session' => null,
                    'resumed' => false,
                    'processing' => true,
                ];
            }

            $this->markDefinitiveFailure($payment, $exception->errorCode);

            $payment->refresh();

            if ($payment->status === PaymentStatus::Pending
                && in_array((string) $payment->gateway_status, ['settlement', 'capture'], true)) {
                throw PaymentException::make('awaiting_finalization', 409, 'Pembayaran sudah diterima dan sedang menunggu penyelesaian pesanan.');
            }

            throw PaymentException::gatewayUnavailable($exception->getMessage(), [
                'gateway_code' => $exception->errorCode,
            ]);
        }

        $this->sessions->put($payment, $order, $initiation);

        return [
            'payment' => $payment->refresh(),
            'order' => $order,
            'session' => $this->sessions->get($payment),
            'resumed' => false,
            'processing' => false,
        ];
    }

    /**
     * Mark a definitive failure only when the payment is still safely pending:
     * a late initiation response must not downgrade verified success evidence.
     */
    private function markDefinitiveFailure(Payment $payment, string $gatewayCode): void
    {
        DB::transaction(function () use ($payment, $gatewayCode): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();
            $order = $locked instanceof Payment
                ? Order::query()->whereKey($locked->order_id)->lockForUpdate()->first()
                : null;

            if (! $locked instanceof Payment || ! $order instanceof Order) {
                return;
            }

            if ($locked->status !== PaymentStatus::Pending
                || $order->status !== OrderStatus::AwaitingPayment
                || in_array((string) $locked->gateway_status, ['settlement', 'capture'], true)) {
                return;
            }

            $locked->status = PaymentStatus::Failed;
            $locked->gateway_status = $gatewayCode;
            $locked->save();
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

        if ((int) $order->total <= 0) {
            throw PaymentException::orderNotPayable('Total pesanan tidak valid.');
        }

        if (strtoupper((string) $order->currency) !== 'IDR') {
            throw PaymentException::orderNotPayable('Mata uang pesanan tidak didukung.');
        }
    }

    private function createAttempt(Order $order, string $method): Payment
    {
        $sequence = Payment::query()->where('order_id', $order->id)->count() + 1;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = $this->merchantReference((string) $order->reference, $sequence + $attempt);

            $payment = new Payment;
            $payment->order_id = (int) $order->id;
            $payment->provider = 'midtrans';
            $payment->merchant_reference = $reference;
            $payment->method = $method;
            $payment->amount = (int) $order->total;
            $payment->currency = 'IDR';
            $payment->status = PaymentStatus::Pending;

            try {
                $payment->save();

                return $payment;
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }
            }
        }

        throw PaymentException::gatewayUnavailable('Tidak dapat membuat referensi pembayaran yang unik.');
    }

    private function merchantReference(string $orderReference, int $sequence): string
    {
        $base = preg_replace('/[^A-Za-z0-9._-]/', '-', $orderReference) ?? 'ORDER';
        $base = trim($base, '-');
        $suffix = '-P'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
        $maxBase = self::MAX_REFERENCE_LENGTH - strlen($suffix);

        if (strlen($base) > $maxBase) {
            $base = substr($base, 0, $maxBase);
        }

        return $base.$suffix;
    }
}
