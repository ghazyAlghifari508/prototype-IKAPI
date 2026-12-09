<?php

use App\Contracts\Payments\EntitlementGranter;
use App\Contracts\Payments\PublisherEarningRecorder;
use App\Enums\EarningStatus;
use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\FulfillmentException;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Payments\FinalizeVerifiedPayment;
use App\Services\Payments\GatewayStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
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

    $this->reference = 'IKP-FIN-'.uniqid().'-P01';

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

    $this->addItem = function (array $overrides = [], ?PublisherProfile $publisher = null): OrderItem {
        $publisher ??= $this->publisher;

        $book = Book::factory()->published()->create([
            'publisher_profile_id' => $publisher->id,
            'title' => 'Buku Final',
            'slug' => 'buku-final-'.uniqid(),
            'price' => 80000,
            'discount_percent' => 0,
            'file_path' => 'ebooks/final.pdf',
        ]);

        return OrderItem::factory()->create(array_merge([
            'order_id' => $this->order->id,
            'book_id' => $book->id,
            'publisher_profile_id' => $publisher->id,
            'book_title' => 'Buku Final',
            'book_slug' => $book->slug,
            'unit_price' => 80000,
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => 80000,
            'platform_fee_amount' => null,
            'publisher_earning_amount' => null,
        ], $overrides));
    };

    $this->status = function (array $overrides = []): GatewayStatus {
        return new GatewayStatus(
            merchantReference: $overrides['reference'] ?? $this->reference,
            gatewayTransactionId: array_key_exists('transactionId', $overrides) ? $overrides['transactionId'] : 'tx-1',
            rawStatus: $overrides['raw'] ?? 'settlement',
            normalizedStatus: PaymentStatus::Paid,
            grossAmount: $overrides['amount'] ?? 80000,
            fraudStatus: $overrides['fraud'] ?? 'accept',
            statusCode: '200',
            paymentType: 'bank_transfer',
            paidAt: $overrides['paidAt'] ?? null,
        );
    };

    $this->finalizer = app(FinalizeVerifiedPayment::class);
});

it('atomically marks payment and order paid and creates downstream effects', function () {
    $item = ($this->addItem)();
    PaymentNotification::factory()->create([
        'payment_id' => $this->payment->id,
        'merchant_reference' => $this->reference,
        'gateway_status' => 'settlement',
        'gross_amount' => 80000,
        'signature_verified' => true,
        'processing_result' => null,
        'processed_at' => null,
    ]);

    $result = ($this->finalizer)->execute($this->payment, ($this->status)());

    expect($result['payment_status'])->toBe('paid')
        ->and($result['order_status'])->toBe('paid')
        ->and($result['entitlements_created'])->toBe(1)
        ->and($result['earnings_created'])->toBe(1)
        ->and($result['already_finalized'])->toBeFalse();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->payment->paid_at)->not->toBeNull()
        ->and($this->payment->gateway_transaction_id)->toBe('tx-1')
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($this->order->paid_at)->not->toBeNull();

    $entitlement = BookEntitlement::query()->firstOrFail();
    $earning = PublisherEarning::query()->firstOrFail();
    $notification = PaymentNotification::query()->firstOrFail();

    expect($entitlement->user_id)->toBe($this->buyer->id)
        ->and($entitlement->book_id)->toBe($item->book_id)
        ->and($entitlement->order_item_id)->toBe($item->id)
        ->and($entitlement->status)->toBe(EntitlementStatus::Active)
        ->and($earning->publisher_profile_id)->toBe($this->publisher->id)
        ->and($earning->order_item_id)->toBe($item->id)
        ->and($earning->gross_amount)->toBe(80000)
        ->and($earning->platform_fee_amount)->toBe(0)
        ->and($earning->net_amount)->toBe(80000)
        ->and($earning->status)->toBe(EarningStatus::Pending)
        ->and($earning->available_at)->toBeNull()
        ->and($notification->processing_result)->toBe('accepted')
        ->and($notification->processed_at)->not->toBeNull();
});

it('creates one entitlement and earning per item for multi-publisher orders', function () {
    $otherPublisher = PublisherProfile::factory()->create();
    ($this->addItem)(['subtotal' => 80000], $this->publisher);
    ($this->addItem)(['subtotal' => 75000, 'unit_price' => 75000], $otherPublisher);
    $this->order->update(['subtotal' => 155000, 'total' => 155000]);
    $this->payment->update(['amount' => 155000]);

    $result = ($this->finalizer)->execute($this->payment, ($this->status)(['amount' => 155000]));

    expect($result['entitlements_created'])->toBe(2)
        ->and($result['earnings_created'])->toBe(2)
        ->and(BookEntitlement::query()->count())->toBe(2)
        ->and(PublisherEarning::query()->count())->toBe(2)
        ->and(PublisherEarning::query()->where('publisher_profile_id', $this->publisher->id)->value('net_amount'))->toBe(80000)
        ->and(PublisherEarning::query()->where('publisher_profile_id', $otherPublisher->id)->value('net_amount'))->toBe(75000);
});

it('uses the historical net item subtotal for discounted purchases', function () {
    ($this->addItem)(['unit_price' => 100000, 'discount_amount' => 20000, 'subtotal' => 80000]);

    ($this->finalizer)->execute($this->payment, ($this->status)());

    expect(PublisherEarning::query()->firstOrFail()->gross_amount)->toBe(80000);
});

it('applies an approved order-item platform fee snapshot', function () {
    ($this->addItem)(['platform_fee_amount' => 5000]);

    ($this->finalizer)->execute($this->payment, ($this->status)());

    $earning = PublisherEarning::query()->firstOrFail();

    expect($earning->platform_fee_amount)->toBe(5000)
        ->and($earning->net_amount)->toBe(75000);
});

it('is idempotent for an already finalized payment', function () {
    ($this->addItem)();
    ($this->finalizer)->execute($this->payment, ($this->status)());

    $second = ($this->finalizer)->execute($this->payment->refresh(), ($this->status)());

    expect($second['already_finalized'])->toBeTrue()
        ->and($second['entitlements_created'])->toBe(0)
        ->and($second['earnings_created'])->toBe(0)
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1);
});

it('preserves an existing active entitlement', function () {
    $item = ($this->addItem)();
    $existing = BookEntitlement::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $item->book_id,
        'order_item_id' => $item->id,
        'status' => EntitlementStatus::Active,
    ]);

    $result = ($this->finalizer)->execute($this->payment, ($this->status)());

    expect($result['entitlements_created'])->toBe(0)
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(BookEntitlement::query()->firstOrFail()->id)->toBe($existing->id)
        ->and($existing->refresh()->granted_at)->not->toBeNull();
});

it('rolls back everything when an entitlement is revoked', function () {
    $item = ($this->addItem)();
    BookEntitlement::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $item->book_id,
        'order_item_id' => $item->id,
        'status' => EntitlementStatus::Revoked,
    ]);

    expect(fn () => ($this->finalizer)->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(PublisherEarning::query()->count())->toBe(0)
        ->and(BookEntitlement::query()->firstOrFail()->status)->toBe(EntitlementStatus::Revoked);
});

it('detects an inconsistent existing earning', function () {
    $item = ($this->addItem)();
    PublisherEarning::factory()->create([
        'publisher_profile_id' => $this->publisher->id,
        'order_item_id' => $item->id,
        'gross_amount' => 999,
        'platform_fee_amount' => 0,
        'net_amount' => 999,
    ]);

    expect(fn () => ($this->finalizer)->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and(PublisherEarning::query()->count())->toBe(1);
});

it('rejects invalid fees and untrusted evidence without mutation', function (Closure $mutate, Closure $status) {
    ($this->addItem)($mutate());

    try {
        ($this->finalizer)->execute($this->payment, $status());
    } catch (FulfillmentException) {
        // expected
    }

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(BookEntitlement::query()->count())->toBe(0)
        ->and(PublisherEarning::query()->count())->toBe(0);
})->with([
    'fee above gross' => [fn (): array => ['platform_fee_amount' => 90000], fn (): GatewayStatus => new GatewayStatus('x', 'tx-1', 'settlement', PaymentStatus::Paid, 80000, 'accept')],
]);

it('rejects untrusted or mismatched evidence', function (array $overrides, string $case) {
    ($this->addItem)();

    if ($case === 'transaction') {
        $this->payment->gateway_transaction_id = 'tx-local';
        $this->payment->save();
    }

    try {
        ($this->finalizer)->execute($this->payment, ($this->status)($overrides));
        expect(false)->toBeTrue("Expected failure for {$case}");
    } catch (FulfillmentException) {
        // expected
    }

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(BookEntitlement::query()->count())->toBe(0)
        ->and(PublisherEarning::query()->count())->toBe(0);
})->with([
    'reference mismatch' => [['reference' => 'OTHER-REF'], 'reference'],
    'amount mismatch' => [['amount' => 50000], 'amount'],
    'transaction mismatch' => [['transactionId' => 'tx-other'], 'transaction'],
    'pending status' => [['raw' => 'pending'], 'pending'],
    'capture challenged' => [['raw' => 'capture', 'fraud' => 'challenge'], 'capture'],
]);

it('rejects currency mismatches', function () {
    $this->order->update(['currency' => 'USD']);
    ($this->addItem)();

    expect(fn () => ($this->finalizer)->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects orders without items', function () {
    expect(fn () => ($this->finalizer)->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);
});

it('does not falsely treat paid payment with unpaid order as finalized', function () {
    ($this->addItem)();
    $this->payment->status = PaymentStatus::Paid;
    $this->payment->save();

    expect(fn () => ($this->finalizer)->execute($this->payment->refresh(), ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(BookEntitlement::query()->count())->toBe(0);
});

it('preserves late settlement on a terminal attempt as a conflict', function () {
    ($this->addItem)();
    $this->payment->status = PaymentStatus::Expired;
    $this->payment->save();

    expect(fn () => ($this->finalizer)->execute($this->payment->refresh(), ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Expired);
});

it('rolls back when earning recording fails', function () {
    ($this->addItem)();

    $this->app->instance(PublisherEarningRecorder::class, new class implements PublisherEarningRecorder
    {
        public function record(int $orderItemId, int $publisherProfileId, int $grossAmount, int $platformFeeAmount): array
        {
            throw FulfillmentException::conflict('forced earning failure');
        }
    });

    $finalizer = $this->app->make(FinalizeVerifiedPayment::class);

    expect(fn () => $finalizer->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(BookEntitlement::query()->count())->toBe(0)
        ->and(PublisherEarning::query()->count())->toBe(0);
});

it('rolls back when entitlement granting fails', function () {
    ($this->addItem)();

    $this->app->instance(EntitlementGranter::class, new class implements EntitlementGranter
    {
        public function grant(int $userId, int $bookId, int $orderItemId): array
        {
            throw FulfillmentException::conflict('forced entitlement failure');
        }
    });

    $finalizer = $this->app->make(FinalizeVerifiedPayment::class);

    expect(fn () => $finalizer->execute($this->payment, ($this->status)()))
        ->toThrow(FulfillmentException::class);

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(PublisherEarning::query()->count())->toBe(0);
});
