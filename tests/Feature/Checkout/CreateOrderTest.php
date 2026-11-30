<?php

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->cart = Cart::factory()->create(['user_id' => $this->buyer->id]);
    $this->publisher = PublisherProfile::factory()->create();

    $this->makeBook = function (array $overrides = [], ?PublisherProfile $publisher = null): Book {
        $publisher ??= $this->publisher;

        return Book::factory()->published()->create(array_merge([
            'publisher_profile_id' => $publisher->id,
            'title' => 'Buku Checkout',
            'slug' => 'buku-checkout-'.uniqid(),
            'price' => 100000,
            'discount_percent' => 0,
            'file_path' => 'ebooks/buku-checkout.pdf',
        ], $overrides));
    };

    $this->addItem = function (Book $book, int $quantity = 1): CartItem {
        return CartItem::factory()->create([
            'cart_id' => $this->cart->id,
            'book_id' => $book->id,
            'quantity' => $quantity,
            'added_at' => now(),
        ]);
    };

    $this->preview = function (array $payload = []): array {
        $response = $this->actingAs($this->buyer)->postJson('/keranjang/checkout/preview', $payload);
        $response->assertOk();

        return $response->json('data');
    };

    $this->checkout = function (array $payload) {
        return $this->actingAs($this->buyer)->postJson('/keranjang/checkout', $payload);
    };
});

it('persists an order and item snapshot for a valid single-item checkout', function () {
    $book = ($this->makeBook)();
    ($this->addItem)($book);

    $preview = ($this->preview)();
    $response = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-0001',
        'selected_book_ids' => [$book->id],
    ]);

    $response->assertOk()->assertJsonPath('ok', true);
    $data = $response->json('data');

    expect($data['reference'])->toMatch('/^IKP-\d{8}-\d{3,}$/')
        ->and($data['status'])->toBe('awaiting_payment')
        ->and($data['existing_order_id'])->toBeNull()
        ->and($data['subtotal'])->toBe(100000)
        ->and($data['total'])->toBe(100000)
        ->and($data['currency'])->toBe('IDR')
        ->and($data['items'])->toHaveCount(1)
        ->and($data['items'][0])->toMatchArray([
            'book_id' => $book->id,
            'publisher_profile_id' => $this->publisher->id,
            'book_title' => 'Buku Checkout',
            'unit_price' => 100000,
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => 100000,
        ]);

    $order = Order::query()->where('reference', $data['reference'])->firstOrFail();

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->buyer_user_id)->toBe($this->buyer->id)
        ->and($order->payment_expires_at)->not->toBeNull()
        ->and(OrderItem::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(CartItem::query()->where('cart_id', $this->cart->id)->count())->toBe(0);
});

it('persists multiple items and publisher attribution', function () {
    $otherPublisher = PublisherProfile::factory()->create();
    $first = ($this->makeBook)(['price' => 45000]);
    $second = ($this->makeBook)(['price' => 58000], $otherPublisher);
    ($this->addItem)($first);
    ($this->addItem)($second);

    $preview = ($this->preview)();
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-multi',
    ])->assertOk()->json('data');

    $order = Order::query()->where('reference', $data['reference'])->firstOrFail();
    $items = OrderItem::query()->where('order_id', $order->id)->orderBy('id')->get();

    expect($data['subtotal'])->toBe(103000)
        ->and($items)->toHaveCount(2)
        ->and($items[0]->publisher_profile_id)->toBe($this->publisher->id)
        ->and($items[1]->publisher_profile_id)->toBe($otherPublisher->id);
});

it('purchases and consumes only the selected subset', function () {
    $selected = ($this->makeBook)(['price' => 45000]);
    $unselected = ($this->makeBook)(['price' => 58000]);
    ($this->addItem)($selected);
    ($this->addItem)($unselected);

    $preview = ($this->preview)(['selected_book_ids' => [$selected->id]]);
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-subset',
        'selected_book_ids' => [$selected->id],
    ])->assertOk()->json('data');

    expect($data['items'])->toHaveCount(1)
        ->and($data['subtotal'])->toBe(45000)
        ->and(CartItem::query()->where('book_id', $unselected->id)->exists())->toBeTrue()
        ->and(CartItem::query()->where('book_id', $selected->id)->exists())->toBeFalse();
});

it('applies the item discount once without double deduction', function () {
    $book = ($this->makeBook)(['price' => 100000, 'discount_percent' => 20]);
    ($this->addItem)($book);

    $preview = ($this->preview)();
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-discount',
    ])->assertOk()->json('data');

    expect($data['items'][0])->toMatchArray([
        'unit_price' => 100000,
        'discount_amount' => 20000,
        'subtotal' => 80000,
    ])->and($data['subtotal'])->toBe(80000)
        ->and($data['discount_total'])->toBe(0)
        ->and($data['service_fee'])->toBe(0)
        ->and($data['total'])->toBe(80000);
});

it('keeps the temporary zero service fee', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));

    $preview = ($this->preview)();
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-fee',
    ])->assertOk()->json('data');

    expect($data['service_fee'])->toBe(0)
        ->and($data['total'])->toBe($data['subtotal']);
});

it('keeps historical snapshots unchanged after the book price changes', function () {
    $book = ($this->makeBook)(['price' => 50000]);
    ($this->addItem)($book);

    $preview = ($this->preview)();
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-snapshot',
    ])->assertOk()->json('data');

    $book->update(['price' => 90000, 'title' => 'Judul Baru']);

    $item = OrderItem::query()->where('book_id', $book->id)->firstOrFail();

    expect($item->unit_price)->toBe(50000)
        ->and($item->book_title)->toBe('Buku Checkout')
        ->and($item->subtotal)->toBe(50000)
        ->and(Order::query()->findOrFail($data['order_id'])->total)->toBe(50000);
});

it('denies guests', function () {
    $this->postJson('/keranjang/checkout', [
        'quote_id' => 'x',
        'idempotency_key' => 'guest',
    ])->assertUnauthorized();
});

it('denies inactive buyers', function () {
    $inactive = User::factory()->buyer()->inactive()->create();
    Cart::factory()->create(['user_id' => $inactive->id]);

    $this->actingAs($inactive)->postJson('/keranjang/checkout', [
        'quote_id' => 'x',
        'idempotency_key' => 'inactive',
    ])->assertForbidden();
});

it('denies publisher and admin accounts', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->postJson('/keranjang/checkout', [
        'quote_id' => 'x',
        'idempotency_key' => 'role-'.$state,
    ])->assertForbidden();
})->with(['publisher', 'admin']);

it('returns cart_empty for an empty cart', function () {
    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview')
        ->assertStatus(409)
        ->assertJsonPath('code', 'cart_empty');
});

it('does not turn an explicit empty selection into a full-cart checkout', function () {
    ($this->addItem)(($this->makeBook)());

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', ['selected_book_ids' => []])
        ->assertStatus(409)
        ->assertJsonPath('code', 'cart_empty');
});

it('rejects malformed selected identifiers', function (array $payload) {
    ($this->addItem)(($this->makeBook)());

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', $payload)
        ->assertStatus(422);
})->with([
    'string' => [['selected_book_ids' => ['abc']]],
    'zero' => [['selected_book_ids' => [0]]],
]);

it('rejects unavailable books and mixed selections', function () {
    ($this->addItem)(($this->makeBook)(['status' => BookStatus::TakenDown]));

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview')
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_items');
});

it('creates no partial order when a selected item is invalid', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));
    ($this->addItem)(($this->makeBook)(['status' => BookStatus::TakenDown]));

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview')
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_items');

    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(CartItem::query()->count())->toBe(2);
});

it('does not duplicate totals for repeated selected identifiers', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);

    $preview = ($this->preview)(['selected_book_ids' => [$book->id, $book->id]]);
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-dupe',
        'selected_book_ids' => [$book->id],
    ])->assertOk()->json('data');

    expect($data['items'])->toHaveCount(1)
        ->and($data['total'])->toBe(45000);
});

it('reports price_changed after the price changes post-quote', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);

    $preview = ($this->preview)();
    $book->update(['price' => 60000]);

    ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-price',
    ])->assertStatus(409)->assertJsonPath('code', 'price_changed');

    expect(Order::query()->count())->toBe(0)
        ->and(CartItem::query()->count())->toBe(1);
});

it('reports a conflict when the cart item disappears after the quote', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    $item = ($this->addItem)($book);

    $preview = ($this->preview)();
    $item->delete();

    ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-removed',
    ])->assertStatus(409);

    expect(Order::query()->count())->toBe(0);
});

it('ignores browser-supplied status, owner and monetary values', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);
    $otherBuyer = User::factory()->buyer()->create();

    $preview = ($this->preview)();
    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-forged',
        'status' => 'paid',
        'paid_at' => now()->toIso8601String(),
        'buyer_user_id' => $otherBuyer->id,
        'total' => 1,
        'unit_price' => 1,
        'discount_total' => 999,
    ])->assertOk()->json('data');

    $order = Order::query()->where('reference', $data['reference'])->firstOrFail();

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->buyer_user_id)->toBe($this->buyer->id)
        ->and($order->total)->toBe(45000)
        ->and($order->paid_at)->toBeNull();
});

it('returns the existing order for an idempotent retry with the same key', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));

    $preview = ($this->preview)();
    $payload = [
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-retry',
    ];

    $first = ($this->checkout)($payload)->assertOk()->json('data');
    $second = ($this->checkout)($payload)->assertOk()->json('data');

    expect($second['order_id'])->toBe($first['order_id'])
        ->and($second['existing_order_id'])->toBe($first['order_id'])
        ->and(Order::query()->count())->toBe(1)
        ->and(OrderItem::query()->count())->toBe(1);
});

it('rejects reusing an attempt with a different selection', function () {
    $first = ($this->makeBook)(['price' => 45000]);
    $second = ($this->makeBook)(['price' => 58000]);
    ($this->addItem)($first);
    ($this->addItem)($second);

    $preview = ($this->preview)(['selected_book_ids' => [$first->id]]);

    ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-reuse',
        'selected_book_ids' => [$second->id],
    ])->assertStatus(409)->assertJsonPath('code', 'checkout_conflict');

    expect(Order::query()->count())->toBe(0);
});

it('does not expose another buyer quote', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));
    $preview = ($this->preview)();
    $otherBuyer = User::factory()->buyer()->create();

    $this->actingAs($otherBuyer)->postJson('/keranjang/checkout', [
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-other',
    ])->assertStatus(409)->assertJsonPath('code', 'checkout_conflict');

    expect(Order::query()->count())->toBe(0);
});

it('returns an existing owned order when the allocated reference already exists', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);

    $preview = ($this->preview)();

    $existing = Order::factory()->create([
        'reference' => $preview['reference'],
        'buyer_user_id' => $this->buyer->id,
    ]);

    $data = ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-collision',
    ])->assertOk()->json('data');

    expect($data['order_id'])->toBe($existing->id)
        ->and($data['existing_order_id'])->toBe($existing->id)
        ->and(Order::query()->count())->toBe(1);
});

it('creates no payment, entitlement or earning records', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));

    $counts = fn (): array => [
        'payments' => DB::table('payments')->count(),
        'payment_notifications' => DB::table('payment_notifications')->count(),
        'book_entitlements' => DB::table('book_entitlements')->count(),
        'publisher_earnings' => DB::table('publisher_earnings')->count(),
    ];

    $before = $counts();

    $preview = ($this->preview)();
    ($this->checkout)([
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'attempt-isolation',
    ])->assertOk();

    expect($counts())->toBe($before)
        ->and(Order::query()->count())->toBe(1)
        ->and(OrderItem::query()->count())->toBe(1);
});
