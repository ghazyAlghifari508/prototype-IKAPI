<?php

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->makeBook = function (array $overrides = []): Book {
        return Book::factory()->published()->create(array_merge([
            'publisher_profile_id' => $this->publisher->id,
            'title' => 'Buku Keranjang',
            'slug' => 'buku-keranjang-'.uniqid(),
            'author_name' => 'Penulis Demo',
            'price' => 45000,
            'discount_percent' => 0,
            'file_path' => 'demo/ebooks/buku-keranjang.pdf',
        ], $overrides));
    };

    $this->add = function (User $buyer, Book $book) {
        return $this->actingAs($buyer)->postJson('/keranjang/items', ['book_id' => $book->id]);
    };
});

it('starts with an empty cart for a new buyer', function () {
    $this->actingAs($this->buyer)
        ->get(route('cart'))
        ->assertOk()
        ->assertViewIs('buyer.checkout.cart')
        ->assertSee('Keranjang Belanja Kosong');

    expect(Cart::query()->where('user_id', $this->buyer->id)->exists())->toBeFalse();
});

it('persists a book added through the canonical endpoint', function () {
    $book = ($this->makeBook)();

    ($this->add)($this->buyer, $book)
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('created', true)
        ->assertJsonPath('data.count', 1)
        ->assertJsonPath('data.subtotal', 45000)
        ->assertJsonPath('data.items.0.book_id', $book->id);

    $item = CartItem::query()->firstOrFail();

    expect($item->book_id)->toBe($book->id)
        ->and($item->quantity)->toBe(1);

    $this->actingAs($this->buyer)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee($book->title)
        ->assertSee('data-book-id="'.$book->id.'"', false)
        ->assertViewHas('cart', fn (array $cart): bool => $cart['count'] === 1);
});

it('does not duplicate an item that is already in the cart', function () {
    $book = ($this->makeBook)();

    ($this->add)($this->buyer, $book)->assertOk()->assertJsonPath('created', true);
    ($this->add)($this->buyer, $book)->assertOk()->assertJsonPath('created', false)->assertJsonPath('data.count', 1);

    expect(CartItem::query()->count())->toBe(1)
        ->and(Cart::query()->count())->toBe(1);
});

it('rejects unpublished and unpurchasable books', function () {
    $draft = ($this->makeBook)(['status' => 'draft', 'published_at' => null]);
    $incomplete = ($this->makeBook)(['file_path' => null]);

    ($this->add)($this->buyer, $draft)->assertNotFound();

    ($this->add)($this->buyer, $incomplete)
        ->assertStatus(422)
        ->assertJsonValidationErrors('book_id');

    expect(CartItem::query()->count())->toBe(0);
});

it('removes a persisted item and shows the empty state again', function () {
    $book = ($this->makeBook)();
    ($this->add)($this->buyer, $book)->assertOk();

    $this->actingAs($this->buyer)
        ->deleteJson('/keranjang/items/'.$book->id)
        ->assertOk()
        ->assertJsonPath('removed', true)
        ->assertJsonPath('data.count', 0);

    expect(CartItem::query()->count())->toBe(0);

    $this->actingAs($this->buyer)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee('Keranjang Belanja Kosong')
        ->assertDontSee($book->title);
});

it('ignores browser-provided prices and totals', function () {
    $book = ($this->makeBook)(['price' => 45000]);

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/items', [
            'book_id' => $book->id,
            'price' => 1,
            'total' => 1,
            'subtotal' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('data.subtotal', 45000)
        ->assertJsonPath('data.total', 45000);
});

it('keeps every buyer cart isolated', function () {
    $otherBuyer = User::factory()->buyer()->create();
    $book = ($this->makeBook)();

    ($this->add)($this->buyer, $book)->assertOk();

    $this->actingAs($otherBuyer)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee('Keranjang Belanja Kosong')
        ->assertDontSee($book->title);

    $this->actingAs($otherBuyer)
        ->deleteJson('/keranjang/items/'.$book->id)
        ->assertOk()
        ->assertJsonPath('removed', false);

    expect(CartItem::query()->where('book_id', $book->id)->count())->toBe(1);
});

it('lets two buyers own the same book independently', function () {
    $otherBuyer = User::factory()->buyer()->create();
    $book = ($this->makeBook)();

    ($this->add)($this->buyer, $book)->assertOk();
    ($this->add)($otherBuyer, $book)->assertOk();

    expect(CartItem::query()->where('book_id', $book->id)->count())->toBe(2)
        ->and(Cart::query()->count())->toBe(2);
});

it('requires an authenticated buyer', function () {
    $book = ($this->makeBook)();

    $this->postJson('/keranjang/items', ['book_id' => $book->id])->assertUnauthorized();
    $this->deleteJson('/keranjang/items/'.$book->id)->assertUnauthorized();
});

it('applies the persisted discount to the summary', function () {
    $book = ($this->makeBook)(['price' => 100000, 'discount_percent' => 20]);

    ($this->add)($this->buyer, $book)
        ->assertOk()
        ->assertJsonPath('data.subtotal', 80000)
        ->assertJsonPath('data.items.0.effective_unit_price', 80000);
});
