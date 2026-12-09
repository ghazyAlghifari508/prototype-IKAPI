<?php

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Support\Cart\PurchasableCartQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| FL2 / C-08 PurchasableCartQuery and the server-rendered cart page (owner: Falih).
| Runs only on the disposable `_test` database through the B4 guard (RefreshDatabase).
*/

uses(RefreshDatabase::class);

function queryBook(array $attributes = []): Book
{
    return Book::factory()->published()->create(array_merge([
        'file_path' => 'private/books/test.epub',
        'price' => 50000,
    ], $attributes));
}

function putInCart(User $buyer, Book $book): void
{
    $cart = Cart::firstOrCreate(['user_id' => $buyer->id]);
    CartItem::create(['cart_id' => $cart->id, 'book_id' => $book->id, 'quantity' => 1, 'added_at' => now()]);
}

function resolveCart(User $buyer, ?array $selected = null): array
{
    return app(PurchasableCartQuery::class)->resolve($buyer, $selected);
}

it('resolves the whole cart with server prices', function () {
    $buyer = User::factory()->buyer()->create();
    $a = queryBook(['price' => 50000]);
    $b = queryBook(['price' => 30000, 'discount_percent' => 50]);
    putInCart($buyer, $a);
    putInCart($buyer, $b);

    $result = resolveCart($buyer);

    expect($result['can_checkout'])->toBeTrue()
        ->and($result['currency'])->toBe('IDR')
        ->and($result['reason'])->toBeNull()
        ->and($result['invalid_items'])->toBe([])
        ->and($result['items'])->toHaveCount(2)
        ->and($result['items'][0]['book_id'])->toBe($a->id)
        ->and($result['items'][0]['effective_unit_price'])->toBe(50000)
        ->and($result['items'][1]['unit_price'])->toBe(30000)
        ->and($result['items'][1]['effective_unit_price'])->toBe(15000)
        ->and($result['items'][1]['line_subtotal'])->toBe(15000)
        ->and($result['items'][0]['publisher_profile_id'])->toBe($a->publisher_profile_id)
        ->and($result['subtotal'])->toBe(65000);
});

it('resolves only the selected subset of the cart', function () {
    $buyer = User::factory()->buyer()->create();
    $a = queryBook(['price' => 50000]);
    $b = queryBook(['price' => 30000]);
    putInCart($buyer, $a);
    putInCart($buyer, $b);

    $result = resolveCart($buyer, [$b->id]);

    expect($result['items'])->toHaveCount(1)
        ->and($result['items'][0]['book_id'])->toBe($b->id)
        ->and($result['subtotal'])->toBe(30000)
        ->and($result['can_checkout'])->toBeTrue();
});

it('accepts selected ids as numeric strings and ignores duplicates', function () {
    $buyer = User::factory()->buyer()->create();
    $a = queryBook();
    putInCart($buyer, $a);

    $result = resolveCart($buyer, [(string) $a->id, $a->id, (string) $a->id]);

    expect($result['items'])->toHaveCount(1)
        ->and($result['subtotal'])->toBe(50000);
});

it('reports a selected book that is not in the buyers cart as not_in_cart', function () {
    $buyer = User::factory()->buyer()->create();
    $inCart = queryBook();
    $notInCart = queryBook();
    putInCart($buyer, $inCart);

    $result = resolveCart($buyer, [$inCart->id, $notInCart->id, 999999]);

    expect($result['invalid_items'])->toBe([
        ['book_id' => $notInCart->id, 'reason' => 'not_in_cart'],
        ['book_id' => 999999, 'reason' => 'not_in_cart'],
    ])
        ->and($result['items'])->toHaveCount(1)
        ->and($result['can_checkout'])->toBeFalse();
});

it('never reads another buyers cart, even if their book id is selected', function () {
    $owner = User::factory()->buyer()->create();
    $other = User::factory()->buyer()->create();
    $book = queryBook();
    putInCart($owner, $book);

    $result = resolveCart($other, [$book->id]);

    expect($result['items'])->toBe([])
        ->and($result['invalid_items'])->toBe([['book_id' => $book->id, 'reason' => 'not_in_cart']])
        ->and($result['subtotal'])->toBe(0)
        ->and($result['can_checkout'])->toBeFalse();
});

it('flags unavailable books and keeps them out of items and the subtotal', function () {
    $buyer = User::factory()->buyer()->create();
    $good = queryBook(['price' => 30000]);
    $gone = queryBook(['price' => 50000]);
    putInCart($buyer, $good);
    putInCart($buyer, $gone);
    Book::whereKey($gone->id)->update(['status' => 'taken_down']);

    $whole = resolveCart($buyer);
    expect($whole['items'])->toHaveCount(1)
        ->and($whole['invalid_items'])->toBe([['book_id' => $gone->id, 'reason' => 'unavailable']])
        ->and($whole['subtotal'])->toBe(30000)
        ->and($whole['can_checkout'])->toBeFalse();

    // Selecting only the valid line lets the buyer check out without removing the dead one first.
    $subset = resolveCart($buyer, [$good->id]);
    expect($subset['can_checkout'])->toBeTrue()
        ->and($subset['invalid_items'])->toBe([]);
});

it('treats a missing cart as empty and not checkout-able', function () {
    $buyer = User::factory()->buyer()->create();

    $result = resolveCart($buyer);

    expect($result)->toMatchArray([
        'cart_id' => null,
        'items' => [],
        'invalid_items' => [],
        'subtotal' => 0,
        'can_checkout' => false,
        'reason' => 'empty',
    ]);
});

it('treats an existing but empty cart as empty', function () {
    $buyer = User::factory()->buyer()->create();
    $cart = Cart::factory()->create(['user_id' => $buyer->id]);

    $result = resolveCart($buyer);

    expect($result['cart_id'])->toBe($cart->id)
        ->and($result['can_checkout'])->toBeFalse()
        ->and($result['reason'])->toBe('empty');
});

it('re-reads the price from the catalog on every call', function () {
    $buyer = User::factory()->buyer()->create();
    $book = queryBook(['price' => 50000]);
    putInCart($buyer, $book);

    expect(resolveCart($buyer)['subtotal'])->toBe(50000);

    Book::whereKey($book->id)->update(['price' => 70000]);

    expect(resolveCart($buyer)['subtotal'])->toBe(70000);
});

it('does not write anything', function () {
    $buyer = User::factory()->buyer()->create();
    putInCart($buyer, queryBook());

    $before = [Cart::count(), CartItem::count(), CartItem::first()->updated_at];

    resolveCart($buyer);
    resolveCart($buyer, [999]);

    expect([Cart::count(), CartItem::count(), CartItem::first()->updated_at])->toEqual($before);
});

describe('cart page', function () {
    it('shows the server count, subtotal source and no demo lines', function () {
        $buyer = User::factory()->buyer()->create();
        putInCart($buyer, queryBook(['title' => 'Buku Satu']));
        putInCart($buyer, queryBook(['title' => 'Buku Dua']));

        $response = $this->actingAs($buyer)->get(route('cart'));

        // Exactly one rendered line (and one remove control) per server cart item: no leftover
        // prototype markup after the loop.
        expect(substr_count($response->getContent(), 'class="cart-item '))->toBe(2)
            ->and(substr_count($response->getContent(), 'onclick="removeCartItem('))->toBe(2);

        $response
            ->assertOk()
            ->assertSee('2 buku')
            ->assertSee('Buku Satu')
            ->assertSee('Buku Dua')
            ->assertDontSee('Laskar Aksara Pasundan')
            ->assertDontSee('Pendidikan Karakter Sunda')
            // Filled view visible, empty view hidden.
            ->assertSee('gap-4 hidden" id="cart-empty-view"', false)
            ->assertDontSee('items-start hidden" id="cart-filled-view"', false);
    });

    it('shows the empty state for a buyer without items', function () {
        $buyer = User::factory()->buyer()->create();

        $this->actingAs($buyer)->get(route('cart'))
            ->assertOk()
            ->assertSee('0 buku')
            // Empty view visible, filled view hidden.
            ->assertSee('items-start hidden" id="cart-filled-view"', false)
            ->assertSee('gap-4" id="cart-empty-view"', false);
    });

    it('displays the catalog price, not a price the browser could send', function () {
        $buyer = User::factory()->buyer()->create();
        $book = queryBook(['price' => 50000]);
        putInCart($buyer, $book);

        // Price changes after the line was added: the page must follow the catalog.
        Book::whereKey($book->id)->update(['price' => 65000]);

        $this->actingAs($buyer)->get(route('cart', ['price' => 1]))
            ->assertOk()
            ->assertSee('data-price="65000"', false)
            ->assertDontSee('data-price="1"', false);
    });

    it('marks unavailable lines and zeroes their display price so totals exclude them', function () {
        $buyer = User::factory()->buyer()->create();
        $book = queryBook(['price' => 50000]);
        putInCart($buyer, $book);
        Book::whereKey($book->id)->update(['status' => 'archived']);

        $this->actingAs($buyer)->get(route('cart'))
            ->assertOk()
            ->assertSee('data-unavailable="true"', false)
            ->assertSee('data-price="0"', false)
            ->assertSee('Tidak tersedia saat ini');
    });
});
