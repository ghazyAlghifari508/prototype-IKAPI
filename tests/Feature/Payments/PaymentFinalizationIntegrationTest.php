<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Payments\GatewayStatus;
use App\Services\Payments\VerifiedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->fake = new FakePaymentGateway;
    $this->app->instance(PaymentGateway::class, $this->fake);

    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->order = Order::factory()->create([
        'buyer_user_id' => $this->buyer->id,
        'status' => OrderStatus::AwaitingPayment,
        'subtotal' => 80000,
        'discount_total' => 0,
        'service_fee' => 0,
        'total' => 80000,
        'currency' => 'IDR',
        'payment_expires_at' => now()->addDay(),
    ]);

    $this->reference = 'IKP-INT-'.uniqid().'-P01';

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

    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Integrasi',
        'slug' => 'buku-integrasi-'.uniqid(),
        'price' => 80000,
        'discount_percent' => 0,
        'file_path' => 'ebooks/integrasi.pdf',
    ]);

    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => 'Buku Integrasi',
        'book_slug' => $book->slug,
        'unit_price' => 80000,
        'quantity' => 1,
        'discount_amount' => 0,
        'subtotal' => 80000,
        'platform_fee_amount' => null,
        'publisher_earning_amount' => null,
    ]);

    $this->fake->notification = new VerifiedNotification(
        valid: true,
        orderId: $this->reference,
        statusCode: '200',
        grossAmount: '80000.00',
        transactionStatus: 'settlement',
        fraudStatus: 'accept',
        paymentType: 'bank_transfer',
    );

    $this->fake->status = new GatewayStatus(
        merchantReference: $this->reference,
        gatewayTransactionId: 'tx-settlement',
        rawStatus: 'settlement',
        normalizedStatus: PaymentStatus::Paid,
        grossAmount: 80000,
        fraudStatus: 'accept',
        statusCode: '200',
        paymentType: 'bank_transfer',
    );

    $this->payload = fn (array $overrides = []): array => array_merge([
        'order_id' => $this->reference,
        'transaction_id' => 'tx-settlement',
        'transaction_status' => 'settlement',
        'status_code' => '200',
        'gross_amount' => '80000.00',
        'fraud_status' => 'accept',
        'payment_type' => 'bank_transfer',
        'signature_key' => 'fake-signature',
    ], $overrides);
});

it('finalizes a verified webhook notification and acknowledges success', function () {
    $response = $this->postJson('/webhooks/midtrans', ($this->payload)())->assertOk();

    expect($response->json('outcome'))->toBe('finalized')
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1)
        ->and(PaymentNotification::query()->firstOrFail()->processing_result)->toBe('accepted')
        ->and(PaymentNotification::query()->firstOrFail()->processed_at)->not->toBeNull();
});

it('does not duplicate effects for a repeated or different notification', function () {
    $this->postJson('/webhooks/midtrans', ($this->payload)())->assertOk();
    $this->postJson('/webhooks/midtrans', ($this->payload)())->assertOk()->assertJsonPath('outcome', 'duplicate');
    $this->postJson('/webhooks/midtrans', ($this->payload)(['transaction_id' => 'tx-settlement-2']))->assertOk();

    expect(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid);
});

it('does not downgrade a paid payment when a stale pending event arrives', function () {
    $this->postJson('/webhooks/midtrans', ($this->payload)())->assertOk();

    $this->fake->status = new GatewayStatus(
        merchantReference: $this->reference,
        gatewayTransactionId: 'tx-settlement',
        rawStatus: 'pending',
        normalizedStatus: PaymentStatus::Pending,
        grossAmount: 80000,
        statusCode: '200',
    );
    $this->fake->notification = new VerifiedNotification(true, $this->reference, '200', '80000.00', 'pending');

    $this->postJson('/webhooks/midtrans', ($this->payload)(['transaction_status' => 'pending']))->assertOk();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1);
});

it('finalizes through the buyer refresh path', function () {
    $response = $this->actingAs($this->buyer)
        ->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')
        ->assertOk();

    expect($response->json('data.payment_status'))->toBe('paid')
        ->and($response->json('data.order_status'))->toBe('paid')
        ->and($response->json('data.processing_outcome'))->toBe('finalized')
        ->and($response->json('data.deferred'))->toBeFalse();

    expect(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1);
});

it('finalizes through the reconciliation command', function () {
    $this->artisan('payments:reconcile', ['--payment' => $this->payment->id])
        ->expectsOutputToContain('finalized')
        ->assertSuccessful();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1)
        ->and(PaymentNotification::query()->count())->toBe(0);
});
