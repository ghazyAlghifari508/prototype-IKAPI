<?php

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Checkout\CreateOrderFromCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->cart = Cart::factory()->create(['user_id' => $this->buyer->id]);
    $this->publisher = PublisherProfile::factory()->create();
    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Rollback',
        'slug' => 'buku-rollback-'.uniqid(),
        'price' => 45000,
        'discount_percent' => 0,
        'file_path' => 'ebooks/buku-rollback.pdf',
    ]);
    $this->cartItem = CartItem::factory()->create([
        'cart_id' => $this->cart->id,
        'book_id' => $this->book->id,
        'quantity' => 1,
        'added_at' => now(),
    ]);

    $this->previewQuote = function (): string {
        return (string) $this->actingAs($this->buyer)
            ->postJson('/keranjang/checkout/preview')
            ->assertOk()
            ->json('data.quote_id');
    };

    $this->service = app(CreateOrderFromCart::class);
});

it('rolls back the order when order item persistence fails', function () {
    $quoteId = ($this->previewQuote)();

    Event::listen('eloquent.creating: '.OrderItem::class, function (): void {
        throw new RuntimeException('forced order item failure');
    });

    $attempt = fn () => $this->service->execute(
        $this->buyer,
        $quoteId,
        'rollback-items',
        null,
    );

    expect($attempt)->toThrow(RuntimeException::class);

    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(CartItem::query()->count())->toBe(1);
});

it('rolls back the order when cart consumption fails', function () {
    $quoteId = ($this->previewQuote)();

    Event::listen('eloquent.deleting: '.CartItem::class, function (): void {
        throw new RuntimeException('forced cart consumption failure');
    });

    $attempt = fn () => $this->service->execute(
        $this->buyer,
        $quoteId,
        'rollback-cart',
        null,
    );

    expect($attempt)->toThrow(RuntimeException::class);

    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(CartItem::query()->count())->toBe(1);
});
