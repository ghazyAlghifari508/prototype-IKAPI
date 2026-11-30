<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    $this->fake = new FakePaymentGateway;
    $this->app->instance(PaymentGateway::class, $this->fake);

    $this->buyer = User::factory()->buyer()->create();

    $this->makeOrder = function (array $overrides = []): Order {
        return Order::factory()->create(array_merge([
            'buyer_user_id' => $this->buyer->id,
            'status' => OrderStatus::AwaitingPayment,
            'subtotal' => 80000,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => 80000,
            'currency' => 'IDR',
            'payment_expires_at' => now()->addDay(),
        ], $overrides));
    };

    $this->pay = function (array $payload) {
        return $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', $payload);
    };
});

it('creates one pending payment attempt and returns the sandbox session', function () {
    $order = ($this->makeOrder)();

    $response = ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca']);

    $response->assertOk()->assertJsonPath('ok', true);
    $data = $response->json('data');

    expect($data['payment_id'])->toBeInt()
        ->and($data['order_id'])->toBe($order->id)
        ->and($data['method'])->toBe('va_bca')
        ->and($data['status'])->toBe('pending')
        ->and($data['amount'])->toBe(80000)
        ->and($data['currency'])->toBe('IDR')
        ->and($data['session']['available'])->toBeTrue()
        ->and($data['session']['token'])->toBe('fake-snap-token')
        ->and($this->fake->initiateCalls)->toBe(1);

    $payment = Payment::query()->findOrFail($data['payment_id']);

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->provider)->toBe('midtrans')
        ->and($payment->amount)->toBe(80000)
        ->and($payment->merchant_reference)->toMatch('/-P01$/')
        ->and(strlen($payment->merchant_reference))->toBeLessThanOrEqual(50)
        ->and($order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($payment->paid_at)->toBeNull();
});

it('uses only the authenticated buyer and persisted order amount', function () {
    $order = ($this->makeOrder)();
    $otherBuyer = User::factory()->buyer()->create();

    $response = ($this->pay)([
        'order_id' => $order->id,
        'method' => 'va_bca',
        'amount' => 1,
        'total' => 1,
        'currency' => 'USD',
        'buyer_user_id' => $otherBuyer->id,
        'status' => 'paid',
    ])->assertOk();

    $payment = Payment::query()->findOrFail($response->json('data.payment_id'));

    expect($payment->amount)->toBe(80000)
        ->and($payment->currency)->toBe('IDR')
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($order->refresh()->buyer_user_id)->toBe($this->buyer->id);
});

it('rejects unsupported methods without creating an attempt or calling the gateway', function () {
    $order = ($this->makeOrder)();

    ($this->pay)(['order_id' => $order->id, 'method' => 'alfamart'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'invalid_method');

    expect(Payment::query()->count())->toBe(0)
        ->and($this->fake->initiateCalls)->toBe(0);
});

it('rejects non-payable orders', function (array $overrides, string $message) {
    $order = ($this->makeOrder)($overrides);

    ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'order_not_payable');

    expect(Payment::query()->count())->toBe(0)
        ->and($this->fake->initiateCalls)->toBe(0);
})->with([
    'paid' => [['status' => OrderStatus::Paid], 'paid'],
    'cancelled' => [['status' => OrderStatus::Cancelled], 'cancelled'],
    'expired' => [['status' => OrderStatus::Expired], 'expired'],
    'elapsed deadline' => [['payment_expires_at' => now()->subMinute()], 'deadline'],
    'zero total' => [['subtotal' => 0, 'total' => 0], 'zero'],
    'non-IDR' => [['currency' => 'USD'], 'currency'],
]);

it('returns not found for another buyer order', function () {
    $order = ($this->makeOrder)();
    $otherBuyer = User::factory()->buyer()->create();

    $this->actingAs($otherBuyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $order->id,
        'method' => 'va_bca',
    ])->assertStatus(404);

    expect(Payment::query()->count())->toBe(0);
});

it('denies guests, inactive buyers and non-buyers', function () {
    $order = ($this->makeOrder)();

    $this->postJson('/keranjang/pembayaran', ['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertUnauthorized();

    $inactive = User::factory()->buyer()->inactive()->create();
    $this->actingAs($inactive)->postJson('/keranjang/pembayaran', ['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertForbidden();
});

it('denies publisher and admin initiation', function (string $role) {
    $order = ($this->makeOrder)();
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->postJson('/keranjang/pembayaran', ['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertForbidden();

    expect(Payment::query()->count())->toBe(0);
})->with(['publisher', 'admin']);

it('resumes the same attempt and token without another gateway call', function () {
    $order = ($this->makeOrder)();
    $payload = ['order_id' => $order->id, 'method' => 'va_bca'];

    $first = ($this->pay)($payload)->assertOk()->json('data');
    $second = ($this->pay)($payload)->assertOk()->json('data');

    expect($second['payment_id'])->toBe($first['payment_id'])
        ->and($second['merchant_reference'])->toBe($first['merchant_reference'])
        ->and($second['session']['token'])->toBe($first['session']['token'])
        ->and($second['resumed'])->toBeTrue()
        ->and($this->fake->initiateCalls)->toBe(1)
        ->and(Payment::query()->count())->toBe(1);
});

it('does not allow a parallel attempt with a different method', function () {
    $order = ($this->makeOrder)();

    ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])->assertOk();

    ($this->pay)(['order_id' => $order->id, 'method' => 'qris'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'payment_in_progress');

    expect($this->fake->initiateCalls)->toBe(1)
        ->and(Payment::query()->count())->toBe(1);
});

it('returns a recovery state when the cached session is unavailable', function () {
    $order = ($this->makeOrder)();
    $payload = ['order_id' => $order->id, 'method' => 'va_bca'];

    $first = ($this->pay)($payload)->assertOk()->json('data');
    Cache::flush();

    $second = ($this->pay)($payload)->assertStatus(202);

    expect($second->json('data.payment_id'))->toBe($first['payment_id'])
        ->and($second->json('data.processing'))->toBeTrue()
        ->and($second->json('data.session.available'))->toBeFalse()
        ->and($this->fake->initiateCalls)->toBe(1)
        ->and(Payment::query()->count())->toBe(1);
});

it('preserves a pending attempt when the provider outcome is unknown', function () {
    $order = ($this->makeOrder)();
    $this->fake->initiationError = PaymentGatewayException::unknownOutcome();

    $response = ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertStatus(202);

    $payment = Payment::query()->findOrFail($response->json('data.payment_id'));

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($response->json('data.processing'))->toBeTrue()
        ->and($response->json('data.session.available'))->toBeFalse();
});

it('marks the attempt failed for a definitive provider rejection', function () {
    $order = ($this->makeOrder)();
    $this->fake->initiationError = PaymentGatewayException::configuration('missing key');

    ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])
        ->assertStatus(502)
        ->assertJsonPath('code', 'gateway_unavailable');

    $payment = Payment::query()->firstOrFail();

    expect($payment->status)->toBe(PaymentStatus::Failed)
        ->and($payment->gateway_status)->toBe('configuration_error')
        ->and($order->refresh()->status)->toBe(OrderStatus::AwaitingPayment);
});

it('exposes only buyer-owned local payment state', function () {
    $order = ($this->makeOrder)();
    $first = ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])->assertOk()->json('data');

    $show = $this->actingAs($this->buyer)->getJson('/keranjang/pembayaran/'.$first['payment_id'])
        ->assertOk();

    expect($show->json('data.payment_id'))->toBe($first['payment_id'])
        ->and($show->json('data.payment_status'))->toBe('pending')
        ->and($show->json('data.order_status'))->toBe('awaiting_payment')
        ->and($show->json('data.session_availability'))->toBeTrue();

    $other = User::factory()->buyer()->create();
    $this->actingAs($other)->getJson('/keranjang/pembayaran/'.$first['payment_id'])
        ->assertForbidden();
});

it('does not create entitlements, earnings or notifications', function () {
    $order = ($this->makeOrder)();

    $counts = fn (): array => [
        'payments' => DB::table('payments')->count(),
        'notifications' => DB::table('payment_notifications')->count(),
        'entitlements' => DB::table('book_entitlements')->count(),
        'earnings' => DB::table('publisher_earnings')->count(),
    ];

    $before = $counts();
    ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])->assertOk();

    $after = $counts();

    expect($after['payments'])->toBe($before['payments'] + 1)
        ->and($after['notifications'])->toBe($before['notifications'])
        ->and($after['entitlements'])->toBe($before['entitlements'])
        ->and($after['earnings'])->toBe($before['earnings'])
        ->and($order->refresh()->status)->toBe(OrderStatus::AwaitingPayment);
});

it('creates one payment for a multi-item multi-publisher order total', function () {
    $order = ($this->makeOrder)(['subtotal' => 155000, 'total' => 155000]);
    $firstPublisher = PublisherProfile::factory()->create();
    $secondPublisher = PublisherProfile::factory()->create();

    foreach ([[$firstPublisher, 80000], [$secondPublisher, 75000]] as [$publisher, $subtotal]) {
        $book = Book::factory()->published()->create([
            'publisher_profile_id' => $publisher->id,
            'title' => 'Buku Multi',
            'slug' => 'buku-multi-'.uniqid(),
            'price' => $subtotal,
            'discount_percent' => 0,
            'file_path' => 'ebooks/multi.pdf',
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'publisher_profile_id' => $publisher->id,
            'book_title' => 'Buku Multi',
            'book_slug' => $book->slug,
            'unit_price' => $subtotal,
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => $subtotal,
        ]);
    }

    $data = ($this->pay)(['order_id' => $order->id, 'method' => 'va_bca'])->assertOk()->json('data');

    expect($data['amount'])->toBe(155000)
        ->and(Payment::query()->count())->toBe(1);
});

it('generates distinct references for distinct orders', function () {
    $firstOrder = ($this->makeOrder)();
    $secondOrder = ($this->makeOrder)();

    $first = ($this->pay)(['order_id' => $firstOrder->id, 'method' => 'va_bca'])->assertOk()->json('data');
    $second = ($this->pay)(['order_id' => $secondOrder->id, 'method' => 'va_bca'])->assertOk()->json('data');

    expect($first['merchant_reference'])->not->toBe($second['merchant_reference'])
        ->and(strlen($second['merchant_reference']))->toBeLessThanOrEqual(50);
});
