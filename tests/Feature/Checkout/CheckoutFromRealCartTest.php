<?php

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Checkout Nyata',
        'slug' => 'buku-checkout-nyata',
        'author_name' => 'Penulis Checkout',
        'price' => 45000,
        'discount_percent' => 0,
        'file_path' => 'demo/ebooks/buku-checkout-nyata.pdf',
    ]);

    $this->book = $book;

    $this->cart = Cart::factory()->create(['user_id' => $this->buyer->id]);
    CartItem::factory()->create([
        'cart_id' => $this->cart->id,
        'book_id' => $book->id,
        'quantity' => 1,
        'added_at' => now(),
    ]);
});

it('turns the real persisted cart into an order and empties the cart', function () {
    $preview = $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', ['selected_book_ids' => [$this->book->id]])
        ->assertOk()
        ->json('data');

    $response = $this->actingAs($this->buyer)->postJson('/keranjang/checkout', [
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'e1-attempt-1',
        'selected_book_ids' => [$this->book->id],
    ])->assertOk();

    $order = Order::query()->firstOrFail();

    expect($order->buyer_user_id)->toBe($this->buyer->id)
        ->and($order->items()->count())->toBe(1)
        ->and($order->total)->toBe(45000)
        ->and(CartItem::query()->count())->toBe(0);

    $response->assertJsonPath('data.order_id', $order->id)
        ->assertJsonPath('data.cart.count', 0)
        ->assertJsonPath('data.total', 45000);
});

it('rejects a selection that is not in the buyer cart', function () {
    $foreign = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'price' => 58000,
        'file_path' => 'demo/ebooks/foreign.pdf',
    ]);

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', ['selected_book_ids' => [$foreign->id]])
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_items');

    expect(Order::query()->count())->toBe(0);
});

it('keeps legitimate availability validation for an unreadable book', function () {
    Book::query()->whereKey($this->book->id)->update(['file_path' => '']);

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', ['selected_book_ids' => [$this->book->id]])
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_items')
        ->assertJsonPath('details.invalid_items.0.reason', 'unavailable');

    expect(Order::query()->count())->toBe(0);
});

it('does not create a second order for a repeated checkout submission', function () {
    $preview = $this->actingAs($this->buyer)
        ->postJson('/keranjang/checkout/preview', ['selected_book_ids' => [$this->book->id]])
        ->json('data');

    $payload = [
        'quote_id' => $preview['quote_id'],
        'idempotency_key' => 'e1-attempt-dup',
        'selected_book_ids' => [$this->book->id],
    ];

    $this->actingAs($this->buyer)->postJson('/keranjang/checkout', $payload)->assertOk();
    $this->actingAs($this->buyer)->postJson('/keranjang/checkout', $payload)->assertOk();

    expect(Order::query()->count())->toBe(1);
});
