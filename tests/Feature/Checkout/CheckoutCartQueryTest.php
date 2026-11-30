<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Checkout\CheckoutCartQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->query = app(CheckoutCartQuery::class);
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
});

function validItemKeys(): array
{
    return [
        'book_id',
        'publisher_profile_id',
        'book_title',
        'book_slug',
        'unit_price',
        'discount_percent',
        'effective_unit_price',
        'quantity',
        'line_subtotal',
    ];
}

it('returns a valid single-item checkout with server prices', function () {
    $book = ($this->makeBook)(['price' => 100000, 'discount_percent' => 20]);
    ($this->addItem)($book);

    $result = $this->query->preview($this->buyer);

    expect($result['cart_id'])->toBe($this->cart->id)
        ->and($result['items'])->toHaveCount(1)
        ->and(array_keys($result['items'][0]))->toBe(validItemKeys())
        ->and($result['items'][0])->toMatchArray([
            'book_id' => $book->id,
            'publisher_profile_id' => $this->publisher->id,
            'book_title' => 'Buku Checkout',
            'unit_price' => 100000,
            'discount_percent' => 20,
            'effective_unit_price' => 80000,
            'quantity' => 1,
            'line_subtotal' => 80000,
        ])
        ->and($result['subtotal'])->toBe(80000)
        ->and($result['currency'])->toBe('IDR')
        ->and($result['invalid_items'])->toBe([])
        ->and($result['can_checkout'])->toBeTrue()
        ->and($result['items'][0])->not->toHaveKey('file_path');
});

it('sums multiple cart items from the database', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));
    ($this->addItem)(($this->makeBook)(['price' => 58000, 'discount_percent' => 0]));

    $result = $this->query->preview($this->buyer);

    expect($result['items'])->toHaveCount(2)
        ->and($result['subtotal'])->toBe(103000)
        ->and($result['can_checkout'])->toBeTrue();
});

it('uses the whole cart when selection is omitted', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));
    ($this->addItem)(($this->makeBook)(['price' => 58000]));

    expect($this->query->preview($this->buyer)['items'])->toHaveCount(2);
});

it('only charges an explicit selected subset', function () {
    $selected = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($selected);
    ($this->addItem)(($this->makeBook)(['price' => 58000]));

    $result = $this->query->preview($this->buyer, [$selected->id]);

    expect($result['items'])->toHaveCount(1)
        ->and($result['items'][0]['book_id'])->toBe($selected->id)
        ->and($result['subtotal'])->toBe(45000)
        ->and($result['can_checkout'])->toBeTrue();
});

it('calculates the approved discount using integer IDR', function () {
    ($this->addItem)(($this->makeBook)(['price' => 75000, 'discount_percent' => 20]));

    $item = $this->query->preview($this->buyer)['items'][0];

    expect($item['unit_price'])->toBe(75000)
        ->and($item['effective_unit_price'])->toBe(60000)
        ->and($item['line_subtotal'])->toBe(60000);
});

it('preserves publisher attribution for multi-publisher carts', function () {
    $otherPublisher = PublisherProfile::factory()->create();
    $first = ($this->makeBook)(['price' => 45000]);
    $second = ($this->makeBook)(['price' => 58000], $otherPublisher);
    ($this->addItem)($first);
    ($this->addItem)($second);

    $result = $this->query->preview($this->buyer);

    $byBook = collect($result['items'])->keyBy('book_id');

    expect($byBook[$first->id]['publisher_profile_id'])->toBe($this->publisher->id)
        ->and($byBook[$second->id]['publisher_profile_id'])->toBe($otherPublisher->id);
});

it('uses the current database price at query time', function () {
    $book = ($this->makeBook)(['price' => 50000]);
    ($this->addItem)($book);

    expect($this->query->preview($this->buyer)['subtotal'])->toBe(50000);

    $book->update(['price' => 61000]);

    expect($this->query->preview($this->buyer)['subtotal'])->toBe(61000);
});

it('returns an empty outcome without creating a cart', function () {
    $buyerWithoutCart = User::factory()->buyer()->create();

    $result = $this->query->preview($buyerWithoutCart);

    expect($result['cart_id'])->toBeNull()
        ->and($result['items'])->toBe([])
        ->and($result['invalid_items'])->toBe([])
        ->and($result['subtotal'])->toBe(0)
        ->and($result['can_checkout'])->toBeFalse()
        ->and(Cart::query()->where('user_id', $buyerWithoutCart->id)->exists())->toBeFalse();
});

it('marks an empty cart as non-checkoutable', function () {
    $result = $this->query->preview($this->buyer);

    expect($result['cart_id'])->toBe($this->cart->id)
        ->and($result['items'])->toBe([])
        ->and($result['can_checkout'])->toBeFalse();
});

it('treats an explicit empty selection as empty, not the whole cart', function () {
    ($this->addItem)(($this->makeBook)());

    $result = $this->query->preview($this->buyer, []);

    expect($result['items'])->toBe([])
        ->and($result['subtotal'])->toBe(0)
        ->and($result['can_checkout'])->toBeFalse();
});

it('rejects malformed selected identifiers', function (mixed $selection) {
    expect(fn () => $this->query->preview($this->buyer, $selection))
        ->toThrow(ValidationException::class);
})->with([
    'string id' => [['abc']],
    'zero id' => [[0]],
    'nested payload' => [[['price' => 1]]],
]);

it('reports selected books outside the buyer cart as not_in_cart', function () {
    ($this->addItem)(($this->makeBook)());
    $outside = ($this->makeBook)();

    $result = $this->query->preview($this->buyer, [$outside->id]);

    expect($result['items'])->toBe([])
        ->and($result['invalid_items'])->toBe([['book_id' => $outside->id, 'reason' => 'not_in_cart']])
        ->and($result['can_checkout'])->toBeFalse();
});

it('does not expose another buyer cart item', function () {
    $otherBuyer = User::factory()->buyer()->create();
    $otherCart = Cart::factory()->create(['user_id' => $otherBuyer->id]);
    $otherBook = ($this->makeBook)(['title' => 'Buku Rahasia']);
    CartItem::factory()->create([
        'cart_id' => $otherCart->id,
        'book_id' => $otherBook->id,
        'quantity' => 1,
        'added_at' => now(),
    ]);

    $result = $this->query->preview($this->buyer, [$otherBook->id]);

    expect($result['items'])->toBe([])
        ->and($result['invalid_items'])->toBe([['book_id' => $otherBook->id, 'reason' => 'not_in_cart']])
        ->and(json_encode($result))->not->toContain('Buku Rahasia');
});

it('marks unavailable books as invalid', function (BookStatus $status) {
    ($this->addItem)(($this->makeBook)(['status' => $status]));

    $result = $this->query->preview($this->buyer);

    expect($result['items'])->toBe([])
        ->and($result['invalid_items'][0]['reason'])->toBe('unavailable')
        ->and($result['can_checkout'])->toBeFalse();
})->with([
    BookStatus::Draft,
    BookStatus::TakenDown,
    BookStatus::Archived,
]);

it('marks a published book without full-book metadata as unavailable', function () {
    ($this->addItem)(($this->makeBook)(['file_path' => null]));

    $result = $this->query->preview($this->buyer);

    expect($result['invalid_items'])->toBe([['book_id' => $result['invalid_items'][0]['book_id'], 'reason' => 'unavailable']])
        ->and($result['can_checkout'])->toBeFalse();
});

it('marks a missing price as price_missing', function () {
    ($this->addItem)(($this->makeBook)(['price' => 0]));

    $result = $this->query->preview($this->buyer);

    expect($result['items'])->toBe([])
        ->and($result['invalid_items'][0]['reason'])->toBe('price_missing')
        ->and($result['can_checkout'])->toBeFalse();
});

it('blocks checkout when valid and invalid items are mixed', function () {
    $valid = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($valid);
    ($this->addItem)(($this->makeBook)(['status' => BookStatus::TakenDown]));

    $result = $this->query->preview($this->buyer);

    expect($result['items'])->toHaveCount(1)
        ->and($result['invalid_items'])->toHaveCount(1)
        ->and($result['subtotal'])->toBe(45000)
        ->and($result['can_checkout'])->toBeFalse();
});

it('deduplicates repeated selected identifiers', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);

    $result = $this->query->preview($this->buyer, [$book->id, $book->id]);

    expect($result['items'])->toHaveCount(1)
        ->and($result['subtotal'])->toBe(45000);
});

it('denies inactive buyers', function () {
    $inactive = User::factory()->buyer()->inactive()->create();
    Cart::factory()->create(['user_id' => $inactive->id]);

    expect(fn () => $this->query->preview($inactive))
        ->toThrow(AuthorizationException::class);
});

it('denies publisher and admin accounts', function (string $role) {
    $user = User::factory()->{$role}()->create();
    Cart::factory()->create(['user_id' => $user->id]);

    expect(fn () => $this->query->preview($user))
        ->toThrow(AuthorizationException::class);
})->with(['publisher', 'admin']);

it('does not mutate business data during preflight', function () {
    ($this->addItem)(($this->makeBook)(['price' => 45000]));
    ($this->addItem)(($this->makeBook)(['status' => BookStatus::TakenDown]));

    $tables = [
        'carts', 'cart_items', 'books', 'orders', 'order_items',
        'payments', 'book_entitlements', 'publisher_earnings',
    ];

    $before = [];
    foreach ($tables as $table) {
        $before[$table] = DB::table($table)->count();
    }

    $cartBefore = DB::table('cart_items')->orderBy('id')->get()->toArray();

    $this->query->preview($this->buyer);
    $this->query->preview($this->buyer, []);

    foreach ($tables as $table) {
        expect(DB::table($table)->count())->toBe($before[$table]);
    }

    expect(DB::table('cart_items')->orderBy('id')->get()->toArray())->toEqual($cartBefore);
});

it('returns a consistent read-only result across repeated queries', function () {
    $book = ($this->makeBook)(['price' => 45000]);
    ($this->addItem)($book);

    $first = $this->query->preview($this->buyer);
    $second = $this->query->preview($this->buyer);

    expect($second)->toBe($first);
});
