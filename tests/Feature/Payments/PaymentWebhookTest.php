<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\User;
use App\Services\Payments\GatewayStatus;
use App\Services\Payments\VerifiedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->fake = new FakePaymentGateway;
    $this->app->instance(PaymentGateway::class, $this->fake);

    $this->buyer = User::factory()->buyer()->create();
    $this->order = Order::factory()->create([
        'buyer_user_id' => $this->buyer->id,
        'status' => OrderStatus::AwaitingPayment,
        'subtotal' => 80000,
        'total' => 80000,
        'currency' => 'IDR',
        'payment_expires_at' => now()->addDay(),
    ]);

    $this->reference = 'IKP-WEBHOOK-'.uniqid().'-P01';

    $this->payment = Payment::factory()->create([
        'order_id' => $this->order->id,
        'provider' => 'midtrans',
        'merchant_reference' => $this->reference,
        'method' => 'va_bca',
        'amount' => 80000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
        'gateway_status' => 'pending',
        'gateway_transaction_id' => null,
    ]);

    $this->setVerifiedStatus = function (string $rawStatus, ?string $fraud = null, ?int $amount = 80000, ?string $reference = null, ?string $transactionId = 'tx-1'): void {
        $this->fake->notification = new VerifiedNotification(
            valid: true,
            orderId: $reference ?? $this->reference,
            statusCode: '200',
            grossAmount: number_format($amount ?? 80000, 2, '.', ''),
            transactionStatus: $rawStatus,
            fraudStatus: $fraud,
        );

        $this->fake->status = new GatewayStatus(
            merchantReference: $reference ?? $this->reference,
            gatewayTransactionId: $transactionId,
            rawStatus: $rawStatus,
            normalizedStatus: match ($rawStatus) {
                'pending' => PaymentStatus::Pending,
                'settlement' => PaymentStatus::Paid,
                'capture' => $fraud === 'accept' ? PaymentStatus::Paid : null,
                'deny', 'failure' => PaymentStatus::Failed,
                'cancel' => PaymentStatus::Cancelled,
                'expire' => PaymentStatus::Expired,
                default => null,
            },
            grossAmount: $amount ?? 80000,
            fraudStatus: $fraud,
            statusCode: '200',
            paymentType: 'bank_transfer',
        );
    };

    $this->payload = function (array $overrides = []): array {
        return array_merge([
            'order_id' => $this->reference,
            'transaction_id' => 'tx-1',
            'transaction_status' => 'pending',
            'status_code' => '200',
            'gross_amount' => '80000.00',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'signature_key' => 'fake-signature',
        ], $overrides);
    };

    $this->webhook = fn (array $payload) => $this->postJson('/webhooks/midtrans', $payload);
});

it('accepts a valid pending notification and keeps the payment pending', function () {
    ($this->setVerifiedStatus)('pending');
    $response = ($this->webhook)(($this->payload)());

    $response->assertOk();
    $payment = $this->payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->gateway_status)->toBe('pending')
        ->and($payment->last_verified_at)->not->toBeNull()
        ->and(PaymentNotification::query()->count())->toBe(1)
        ->and(PaymentNotification::query()->first()->processing_result)->toBe('accepted');
});

it('stores deferred success evidence and does not mark the payment paid', function () {
    ($this->setVerifiedStatus)('settlement', 'accept');
    $response = ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']));

    $response->assertStatus(503)->assertJsonPath('outcome', 'awaiting_finalization');

    $payment = $this->payment->refresh();
    $notification = PaymentNotification::query()->firstOrFail();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->gateway_status)->toBe('settlement')
        ->and($payment->paid_at)->toBeNull()
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($this->order->paid_at)->toBeNull()
        ->and($notification->processing_result)->toBeNull()
        ->and($notification->processed_at)->toBeNull()
        ->and($notification->signature_verified)->toBeTrue();
});

it('does not acknowledge a duplicate deferred notification as completed', function () {
    ($this->setVerifiedStatus)('settlement', 'accept');
    $payload = ($this->payload)(['transaction_status' => 'settlement']);

    ($this->webhook)($payload)->assertStatus(503);
    ($this->webhook)($payload)->assertStatus(503);

    expect(PaymentNotification::query()->count())->toBe(1)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('returns an idempotent acknowledgment for a completed duplicate', function () {
    ($this->setVerifiedStatus)('pending');
    $payload = ($this->payload)();

    ($this->webhook)($payload)->assertOk();
    ($this->webhook)($payload)->assertOk()->assertJsonPath('outcome', 'duplicate');

    expect(PaymentNotification::query()->count())->toBe(1);
});

it('applies verified non-paid transitions', function (string $raw, string $fraud, PaymentStatus $expected) {
    ($this->setVerifiedStatus)($raw, $fraud);
    ($this->webhook)(($this->payload)(['transaction_status' => $raw, 'fraud_status' => $fraud]))->assertOk();

    expect($this->payment->refresh()->status)->toBe($expected)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment);
})->with([
    'deny' => ['deny', 'accept', PaymentStatus::Failed],
    'cancel' => ['cancel', 'accept', PaymentStatus::Cancelled],
    'expire' => ['expire', 'accept', PaymentStatus::Expired],
]);

it('rejects an invalid signature without business mutations', function () {
    $this->fake->notification = new VerifiedNotification(false, $this->reference, '200', '80000.00', 'settlement');

    ($this->webhook)(($this->payload)())->assertStatus(401);

    expect(PaymentNotification::query()->count())->toBe(0)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects malformed payloads', function () {
    ($this->webhook)(['order_id' => $this->reference])->assertStatus(400);

    expect(PaymentNotification::query()->count())->toBe(0);
});

it('records unknown references without creating payments', function () {
    ($this->setVerifiedStatus)('pending', reference: 'UNKNOWN-REFERENCE');

    ($this->webhook)(($this->payload)(['order_id' => 'UNKNOWN-REFERENCE']))->assertOk();

    $notification = PaymentNotification::query()->firstOrFail();

    expect($notification->payment_id)->toBeNull()
        ->and($notification->processing_result)->toBe('ignored')
        ->and(Payment::query()->count())->toBe(1);
});

it('rejects verified amount mismatches durably', function () {
    ($this->setVerifiedStatus)('settlement', 'accept', amount: 50000);

    ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']))->assertOk()->assertJsonPath('outcome', 'rejected');

    expect(PaymentNotification::query()->firstOrFail()->processing_result)->toBe('rejected')
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects verified reference mismatches', function () {
    ($this->setVerifiedStatus)('settlement', 'accept', reference: 'OTHER-REFERENCE');

    ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']))->assertOk()->assertJsonPath('outcome', 'rejected');

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects a conflicting gateway transaction id', function () {
    $this->payment->gateway_transaction_id = 'tx-local';
    $this->payment->save();
    ($this->setVerifiedStatus)('settlement', 'accept', transactionId: 'tx-other');

    ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']))->assertOk()->assertJsonPath('outcome', 'rejected');

    expect($this->payment->refresh()->gateway_transaction_id)->toBe('tx-local')
        ->and($this->payment->status)->toBe(PaymentStatus::Pending);
});

it('does not treat challenged capture or unknown statuses as paid', function (string $raw, string $fraud) {
    ($this->setVerifiedStatus)($raw, $fraud);
    ($this->webhook)(($this->payload)(['transaction_status' => $raw, 'fraud_status' => $fraud]))->assertOk();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
})->with([
    'challenged capture' => ['capture', 'challenge'],
    'unknown status' => ['refunded', 'accept'],
]);

it('returns temporary failure when provider verification is unavailable', function () {
    $this->fake->statusError = PaymentGatewayException::unknownOutcome();

    ($this->webhook)(($this->payload)())->assertStatus(503);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and(PaymentNotification::query()->first()->processing_result)->toBeNull();
});

it('never downgrades a paid payment', function () {
    $this->payment->status = PaymentStatus::Paid;
    $this->payment->save();
    ($this->setVerifiedStatus)('expire');

    ($this->webhook)(($this->payload)(['transaction_status' => 'expire']))->assertOk();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('keeps late settlement on a terminal attempt as a reviewable conflict', function () {
    $this->payment->status = PaymentStatus::Expired;
    $this->payment->save();
    ($this->setVerifiedStatus)('settlement', 'accept');

    ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']))->assertOk()->assertJsonPath('outcome', 'rejected');

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($this->payment->gateway_status)->toBe('settlement')
        ->and(PaymentNotification::query()->firstOrFail()->processing_result)->toBe('rejected');
});

it('does not create entitlements or earnings', function () {
    ($this->setVerifiedStatus)('settlement', 'accept');

    $before = [
        'entitlements' => DB::table('book_entitlements')->count(),
        'earnings' => DB::table('publisher_earnings')->count(),
    ];

    ($this->webhook)(($this->payload)(['transaction_status' => 'settlement']))->assertStatus(503);

    expect(DB::table('book_entitlements')->count())->toBe($before['entitlements'])
        ->and(DB::table('publisher_earnings')->count())->toBe($before['earnings']);
});
