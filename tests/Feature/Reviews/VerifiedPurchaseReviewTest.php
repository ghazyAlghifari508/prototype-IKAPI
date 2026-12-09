<?php

use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reviews\Concerns\CreatesPurchases;

uses(RefreshDatabase::class, CreatesPurchases::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->otherBuyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->makeBook = function (string $slug = 'buku-ulasan', string $title = 'Buku Ulasan'): Book {
        return Book::factory()->published()->create([
            'publisher_profile_id' => $this->publisher->id,
            'title' => $title,
            'slug' => $slug,
            'author_name' => 'Penulis Uji',
            'price' => 45000,
        ]);
    };

    $this->submit = function (Order $order, int $itemId, array $payload = []) {
        return $this->actingAs($this->buyer)->postJson(route('reviews.store', $order->id), array_merge([
            'order_item_id' => $itemId,
            'rating' => 5,
            'comment' => 'Buku yang bagus dan mudah dipahami.',
        ], $payload));
    };
});

it('accepts a review for a finalized paid purchase', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id)->assertOk()->assertJsonPath('ok', true);

    $review = Review::query()->where('user_id', $this->buyer->id)->where('book_id', $book->id)->firstOrFail();

    expect($review->rating)->toBe(5)
        ->and($review->comment)->toBe('Buku yang bagus dan mudah dipahami.')
        ->and($review->order_item_id)->toBe($item->id)
        ->and($review->status)->toBe(ReviewStatus::Published);
});

it('rejects ratings outside 1-5', function (int $rating) {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id, ['rating' => $rating])
        ->assertStatus(422)
        ->assertJsonValidationErrors('rating');

    expect(Review::query()->count())->toBe(0);
})->with([0, 6]);

it('accepts a rating-only review', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id, ['comment' => ''])->assertOk();

    expect(Review::query()->where('order_item_id', $item->id)->firstOrFail()->comment)->toBeNull();
});

it('rejects a review for an awaiting-payment order', function () {
    $book = ($this->makeBook)();
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $book->title,
        'book_slug' => $book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);
    Payment::factory()->pending()->create(['order_id' => $order->id, 'amount' => 45000]);
    BookEntitlement::factory()->create(['user_id' => $this->buyer->id, 'book_id' => $book->id]);

    ($this->submit)($order, $item->id, [
        'order_status' => 'paid',
        'payment_status' => 'paid',
        'purchase_verified' => true,
    ])->assertStatus(422);

    expect(Review::query()->count())->toBe(0);
});

it('rejects failed and expired payment attempts', function (string $state) {
    $book = ($this->makeBook)();
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $book->title,
        'book_slug' => $book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);
    Payment::factory()->{$state}()->create(['order_id' => $order->id, 'amount' => 45000]);
    BookEntitlement::factory()->create(['user_id' => $this->buyer->id, 'book_id' => $book->id]);

    ($this->submit)($order, $item->id)->assertStatus(422);

    expect(Review::query()->count())->toBe(0);
})->with(['failed', 'expired']);

it('rejects an item that is not part of the order', function () {
    $book = ($this->makeBook)();
    $other = ($this->makeBook)('buku-lain', 'Buku Lain');
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $foreignItem = OrderItem::factory()->create([
        'order_id' => Order::factory()->paid()->withTotals(45000)->create(['buyer_user_id' => $this->otherBuyer->id])->id,
        'book_id' => $other->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $other->title,
        'book_slug' => $other->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    ($this->submit)($order, $foreignItem->id)->assertStatus(422);

    expect(Review::query()->count())->toBe(0);
});

it('denies another buyer using a foreign order identifier', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $this->actingAs($this->otherBuyer)
        ->postJson(route('reviews.store', $order->id), [
            'order_item_id' => $item->id,
            'rating' => 5,
        ])
        ->assertNotFound();

    expect(Review::query()->count())->toBe(0);
});

it('requires an active entitlement', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    BookEntitlement::query()->where('user_id', $this->buyer->id)->delete();

    ($this->submit)($order, $item->id)->assertStatus(422);

    expect(Review::query()->count())->toBe(0);
});

it('prevents duplicate reviews for the same user and book', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id)->assertOk();
    ($this->submit)($order, $item->id)->assertStatus(422)->assertJsonValidationErrors('review');

    expect(Review::query()->where('user_id', $this->buyer->id)->where('book_id', $book->id)->count())->toBe(1);
});

it('stores independent reviews for each book in one order', function () {
    $first = ($this->makeBook)('buku-satu', 'Buku Satu');
    $second = ($this->makeBook)('buku-dua', 'Buku Dua');

    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $first, $this->publisher);

    $item2 = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $second->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $second->title,
        'book_slug' => $second->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);
    BookEntitlement::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $second->id,
        'order_item_id' => $item2->id,
    ]);

    ($this->submit)($order, $item->id, ['rating' => 5, 'comment' => 'Ulasan buku satu'])->assertOk();
    ($this->submit)($order, $item2->id, ['rating' => 3, 'comment' => 'Ulasan buku dua'])->assertOk();

    expect(Review::query()->count())->toBe(2)
        ->and(Review::query()->where('book_id', $first->id)->firstOrFail()->rating)->toBe(5)
        ->and(Review::query()->where('book_id', $second->id)->firstOrFail()->rating)->toBe(3);
});

it('shows the stored review after a page refresh', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id, ['rating' => 4, 'comment' => 'Ulasan tahan refresh'])->assertOk();

    $this->actingAs($this->buyer)
        ->get(route('orders.show', $order->id))
        ->assertOk()
        ->assertSee('Sudah diulas')
        ->assertSee('Ulasan tahan refresh')
        ->assertDontSee('Kirim Ulasan');
});

it('redirects an HTML submission back to the review section', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $this->actingAs($this->buyer)
        ->post(route('reviews.store', $order->id), [
            'order_item_id' => $item->id,
            'rating' => 5,
            'comment' => 'Ulasan lewat form biasa.',
        ])
        ->assertRedirect(route('orders.show', $order->id).'#ulasan-pembelian');

    expect(Review::query()->count())->toBe(1);
});

it('keeps existing review data consistent when another submission fails', function () {
    $book = ($this->makeBook)();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    ($this->submit)($order, $item->id, ['rating' => 5, 'comment' => 'Ulasan pertama.'])->assertOk();

    ($this->submit)($order, $item->id, ['rating' => 1, 'comment' => 'Percobaan kedua.'])->assertStatus(422);

    expect(Review::query()->count())->toBe(1)
        ->and(Review::query()->firstOrFail()->rating)->toBe(5)
        ->and(Review::query()->firstOrFail()->comment)->toBe('Ulasan pertama.');
});
