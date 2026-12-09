<?php

use App\Exceptions\Checkout\PaymentException;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Payments\CompletePrototypePayment;
use App\Support\Payments\PrototypePaymentMode;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payments.mode' => 'prototype']);
    $this->app->detectEnvironment(fn () => 'testing');

    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Demo',
        'slug' => 'buku-demo',
        'author_name' => 'Penulis Demo',
        'price' => 45000,
        'file_path' => 'demo/ebooks/buku-demo.pdf',
    ]);

    $this->cart = Cart::factory()->create(['user_id' => $this->buyer->id]);
    CartItem::factory()->create([
        'cart_id' => $this->cart->id,
        'book_id' => $this->book->id,
        'quantity' => 1,
        'added_at' => now(),
    ]);

    $this->preview = function () {
        $response = $this->actingAs($this->buyer)->postJson('/keranjang/checkout/preview', [
            'selected_book_ids' => [$this->book->id],
        ]);
        $response->assertOk();

        return $response->json('data');
    };

    $this->checkout = function (array $payload) {
        return $this->actingAs($this->buyer)->postJson('/keranjang/checkout', $payload);
    };
});

it('persists a prototype checkout order and exposes it in the pending history tab', function () {
    $preview = ($this->preview)();

    $response = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'demo-attempt-1',
        'selected_book_ids' => [$this->book->id],
    ])->assertOk();

    $order = Order::query()->firstOrFail();

    expect($order->buyer_user_id)->toBe($this->buyer->id)
        ->and($order->status->value)->toBe('awaiting_payment')
        ->and($order->items()->count())->toBe(1)
        ->and($order->total)->toBe(45000);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Semua (1)')
        ->assertSee('Menunggu (1)')
        ->assertSee($order->reference);
});

it('does not duplicate an order when checkout is submitted twice', function () {
    $preview = ($this->preview)();

    $payload = [
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'demo-attempt-dup',
        'selected_book_ids' => [$this->book->id],
    ];

    ($this->checkout)($payload)->assertOk();
    ($this->checkout)($payload)->assertOk();

    expect(Order::query()->count())->toBe(1)
        ->and(OrderItem::query()->count())->toBe(1);
});

it('creates a pending prototype payment without a Midtrans session', function () {
    $preview = ($this->preview)();
    $orderId = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'demo-pay-1',
        'selected_book_ids' => [$this->book->id],
    ])->json('data.order_id');

    $response = $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $orderId,
        'method' => 'qris',
    ])->assertOk();

    $response->assertJsonPath('data.payment_mode', 'prototype')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.session.available', false);

    $payment = Payment::query()->firstOrFail();

    expect($payment->provider)->toBe('prototype')
        ->and($payment->status->value)->toBe('pending')
        ->and($payment->merchant_reference)->toStartWith('PROTO-')
        ->and($payment->gateway_transaction_id)->toBeNull()
        ->and(BookEntitlement::query()->count())->toBe(0);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Menunggu (1)')
        ->assertSee('Berhasil (0)');
});

it('completes the same order and grants demo entitlements idempotently', function () {
    $preview = ($this->preview)();
    $orderId = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'demo-pay-2',
        'selected_book_ids' => [$this->book->id],
    ])->json('data.order_id');

    $paymentId = $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $orderId,
        'method' => 'qris',
    ])->json('data.payment_id');

    $first = $this->actingAs($this->buyer)
        ->postJson(route('payment.prototype.complete', $paymentId))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.order_status', 'paid')
        ->assertJsonPath('data.payment_status', 'paid');

    $paidAt = Payment::query()->findOrFail($paymentId)->paid_at;

    expect(Order::query()->findOrFail($orderId)->status->value)->toBe('paid')
        ->and(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1);

    $second = $this->actingAs($this->buyer)
        ->postJson(route('payment.prototype.complete', $paymentId))
        ->assertOk()
        ->assertJsonPath('data.already_finalized', true);

    expect(BookEntitlement::query()->count())->toBe(1)
        ->and(PublisherEarning::query()->count())->toBe(1)
        ->and(Payment::query()->findOrFail($paymentId)->paid_at->equalTo($paidAt))->toBeTrue()
        ->and(Order::query()->count())->toBe(1);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Semua (1)')
        ->assertSee('Berhasil (1)')
        ->assertSee('Menunggu (0)')
        ->assertSee('Mode Simulasi');

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertSee('Buku Demo')
        ->assertSee('Mulai Baca');

    $item = OrderItem::query()->where('order_id', $orderId)->firstOrFail();

    $this->actingAs($this->buyer)->postJson(route('reviews.store', $orderId), [
        'order_item_id' => $item->id,
        'rating' => 5,
        'comment' => 'Ulasan setelah pembayaran demo.',
    ])->assertOk();
});

it('rejects completing an actual Midtrans payment with the simulator', function () {
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create([
        'buyer_user_id' => $this->buyer->id,
    ]);

    $payment = Payment::factory()->pending()->create([
        'order_id' => $order->id,
        'amount' => 45000,
        'provider' => 'midtrans',
    ]);

    $this->actingAs($this->buyer)
        ->postJson(route('payment.prototype.complete', $payment->id))
        ->assertStatus(409)
        ->assertJsonPath('code', 'not_prototype_payment');

    expect($payment->refresh()->status->value)->toBe('pending')
        ->and($order->refresh()->status->value)->toBe('awaiting_payment');
});

it('disables the simulator in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    expect(PrototypePaymentMode::enabled())->toBeFalse();

    $payment = Payment::factory()->pending()->create(['provider' => 'prototype']);

    try {
        app(CompletePrototypePayment::class)->execute($this->buyer, (int) $payment->id);
        $this->fail('The production simulator must be disabled.');
    } catch (PaymentException $exception) {
        expect($exception->errorCode)->toBe('prototype_disabled');
    }
});

it('disables the simulator when the configured mode is midtrans', function () {
    config(['payments.mode' => 'midtrans']);

    $payment = Payment::factory()->pending()->create(['provider' => 'prototype']);

    $this->actingAs($this->buyer)
        ->postJson(route('payment.prototype.complete', $payment->id))
        ->assertStatus(404)
        ->assertJsonPath('code', 'prototype_disabled');
});

it('keeps a failed checkout from producing an order', function () {
    $other = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'file_path' => 'demo/ebooks/other.pdf',
    ]);

    $this->actingAs($this->buyer)->postJson('/keranjang/checkout/preview', [
        'selected_book_ids' => [$other->id],
    ])->assertStatus(409);

    expect(Order::query()->count())->toBe(0);
});

it('provisions the demo cart from persisted books in prototype mode', function () {
    $buyer = User::factory()->buyer()->create();

    $demoBook = Book::query()->updateOrCreate(['slug' => 'laskar-aksara-pasundan'], [
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Laskar Aksara Pasundan',
        'author_name' => 'Ayi R. Kurnia',
        'price' => 45000,
        'cover_path' => 'covers/laskar-aksara-pasundan.jpg',
        'file_path' => 'demo/ebooks/laskar-aksara-pasundan.pdf',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($buyer)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee('Laskar Aksara Pasundan')
        ->assertSee('data-id="'.$demoBook->id.'"', false);

    expect(Cart::query()->where('user_id', $buyer->id)->firstOrFail()->items()->count())->toBe(1);
});

it('rolls back the whole demo completion when downstream fulfillment fails', function () {
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create([
        'buyer_user_id' => $this->buyer->id,
    ]);

    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $this->book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $this->book->title,
        'book_slug' => $this->book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    $payment = Payment::factory()->pending()->create([
        'order_id' => $order->id,
        'amount' => 45000,
        'provider' => 'prototype',
    ]);

    PublisherEarning::factory()->create([
        'order_item_id' => $item->id,
        'publisher_profile_id' => $this->publisher->id,
        'gross_amount' => 1,
        'platform_fee_amount' => 0,
        'net_amount' => 1,
    ]);

    $this->actingAs($this->buyer)
        ->postJson(route('payment.prototype.complete', $payment->id))
        ->assertStatus(409)
        ->assertJsonPath('code', 'prototype_completion_failed');

    expect($payment->refresh()->status->value)->toBe('pending')
        ->and($order->refresh()->status->value)->toBe('awaiting_payment')
        ->and(BookEntitlement::query()->count())->toBe(0);
});
