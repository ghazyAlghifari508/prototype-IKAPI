<?php

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Support\Cart\CartOperations;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| FL1 / C-07 cart persistence and operations (owner: Falih).
| Runs only on the disposable `_test` database through the B4 guard (RefreshDatabase).
*/

uses(RefreshDatabase::class);

/** A book that satisfies C-04 "purchasable": published, deliverable file, valid price. */
function purchasableBook(array $attributes = []): Book
{
    return Book::factory()->published()->create(array_merge([
        'file_path' => 'private/books/test.epub',
        'price' => 50000,
    ], $attributes));
}

function addJson(User $buyer, mixed $bookId, array $extra = [])
{
    return test()->actingAs($buyer)->postJson(route('cart.items.store'), ['book_id' => $bookId] + $extra);
}

it('adds a purchasable book and creates the buyer cart on first use', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook();

    expect(Cart::where('user_id', $buyer->id)->exists())->toBeFalse();

    addJson($buyer, $book->id)
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('count', 1)
        ->assertJsonPath('items.0.book_id', $book->id)
        ->assertJsonPath('items.0.quantity', 1)
        ->assertJsonPath('subtotal', 50000);

    $cart = Cart::where('user_id', $buyer->id)->firstOrFail();
    expect(CartItem::where('cart_id', $cart->id)->where('book_id', $book->id)->count())->toBe(1);
});

it('is idempotent when the same book is added twice', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook();

    addJson($buyer, $book->id)->assertOk();
    addJson($buyer, $book->id)->assertOk()->assertJsonPath('count', 1);

    expect(Cart::where('user_id', $buyer->id)->count())->toBe(1)
        ->and(CartItem::count())->toBe(1)
        ->and(CartItem::first()->quantity)->toBe(1);
});

it('keeps a single cart per buyer across several books', function () {
    $buyer = User::factory()->buyer()->create();

    addJson($buyer, purchasableBook()->id)->assertOk();
    addJson($buyer, purchasableBook()->id)->assertOk()->assertJsonPath('count', 2);

    expect(Cart::where('user_id', $buyer->id)->count())->toBe(1);
});

it('rejects an e-book quantity other than one', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook();

    addJson($buyer, $book->id, ['quantity' => 2])->assertStatus(422)->assertJsonValidationErrors('quantity');
    addJson($buyer, $book->id, ['quantity' => 0])->assertStatus(422)->assertJsonValidationErrors('quantity');

    expect(CartItem::count())->toBe(0);
});

it('rejects a missing or malformed book id', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->postJson(route('cart.items.store'), [])->assertStatus(422)->assertJsonValidationErrors('book_id');
    addJson($buyer, 'abc')->assertStatus(422)->assertJsonValidationErrors('book_id');
    addJson($buyer, -5)->assertStatus(422)->assertJsonValidationErrors('book_id');
});

it('answers 404 for an unknown book', function () {
    $buyer = User::factory()->buyer()->create();

    addJson($buyer, 999999)->assertStatus(404)->assertJson(['ok' => false, 'code' => 'book_not_found']);

    expect(CartItem::count())->toBe(0);
});

it('answers 409 for books that are not purchasable', function (string $state) {
    $buyer = User::factory()->buyer()->create();

    $book = match ($state) {
        'draft' => Book::factory()->draft()->create(['file_path' => 'private/books/a.epub']),
        'taken_down' => Book::factory()->takenDown()->create(['file_path' => 'private/books/a.epub']),
        'archived' => Book::factory()->archived()->create(['file_path' => 'private/books/a.epub']),
        'no_file' => Book::factory()->published()->create(['file_path' => null]),
    };

    addJson($buyer, $book->id)->assertStatus(409)->assertJson(['ok' => false, 'code' => 'book_unavailable']);

    expect(CartItem::count())->toBe(0);
})->with(['draft', 'taken_down', 'archived', 'no_file']);

it('ignores any client supplied price, cart or user', function () {
    $buyer = User::factory()->buyer()->create();
    $other = User::factory()->buyer()->create();
    $otherCart = Cart::factory()->create(['user_id' => $other->id]);
    $book = purchasableBook(['price' => 50000]);

    addJson($buyer, $book->id, [
        'price' => 1,
        'user_id' => $other->id,
        'cart_id' => $otherCart->id,
    ])->assertOk()->assertJsonPath('subtotal', 50000);

    expect(CartItem::where('cart_id', $otherCart->id)->count())->toBe(0)
        ->and(Cart::where('user_id', $buyer->id)->firstOrFail()->items()->count())->toBe(1);
});

it('shows the discounted price from the server', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook(['price' => 50000, 'discount_percent' => 20]);

    addJson($buyer, $book->id)->assertOk()->assertJsonPath('items.0.price', 40000)->assertJsonPath('subtotal', 40000);
});

it('removes a line from the buyer cart', function () {
    $buyer = User::factory()->buyer()->create();
    $kept = purchasableBook();
    $removed = purchasableBook();

    addJson($buyer, $kept->id)->assertOk();
    addJson($buyer, $removed->id)->assertOk();

    $this->actingAs($buyer)->deleteJson(route('cart.items.destroy', $removed->id))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('items.0.book_id', $kept->id);

    expect(CartItem::where('book_id', $removed->id)->exists())->toBeFalse();
});

it('treats removing a book that is not in the cart as success', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->deleteJson(route('cart.items.destroy', purchasableBook()->id))
        ->assertOk()->assertJsonPath('count', 0);

    $this->actingAs($buyer)->deleteJson(route('cart.items.destroy', 987654))->assertOk();
});

it('never removes a line from another buyers cart', function () {
    $owner = User::factory()->buyer()->create();
    $intruder = User::factory()->buyer()->create();
    $book = purchasableBook();

    addJson($owner, $book->id)->assertOk();

    $this->actingAs($intruder)->deleteJson(route('cart.items.destroy', $book->id))->assertOk();

    expect(CartItem::where('book_id', $book->id)->count())->toBe(1);
});

it('keeps buyers carts isolated in the cart view', function () {
    $a = User::factory()->buyer()->create();
    $b = User::factory()->buyer()->create();
    $bookA = purchasableBook(['title' => 'Buku Milik A']);

    addJson($a, $bookA->id)->assertOk();

    $this->actingAs($b)->get(route('cart'))->assertOk()->assertDontSee('Buku Milik A');
    $this->actingAs($a)->get(route('cart'))->assertOk()->assertSee('Buku Milik A');
});

it('keeps a taken-down book listed but flagged and out of the subtotal', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook(['price' => 50000]);
    $good = purchasableBook(['price' => 30000]);

    addJson($buyer, $book->id)->assertOk();
    addJson($buyer, $good->id)->assertOk();

    Book::whereKey($book->id)->update(['status' => 'taken_down']);

    $view = app(CartOperations::class)->view($buyer);

    expect($view['count'])->toBe(2)
        ->and($view['subtotal'])->toBe(30000)
        ->and(collect($view['items'])->firstWhere('book_id', $book->id)['available'])->toBeFalse();

    $this->actingAs($buyer)->get(route('cart'))->assertOk()->assertSee('Tidak tersedia saat ini');
});

it('lets a buyer remove an unavailable book that is still in the cart', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook();

    addJson($buyer, $book->id)->assertOk();
    Book::whereKey($book->id)->update(['status' => 'taken_down']);

    $this->actingAs($buyer)->deleteJson(route('cart.items.destroy', $book->id))->assertOk()->assertJsonPath('count', 0);
});

it('renders the cart page from the server cart', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook(['title' => 'Judul Dari Server']);

    addJson($buyer, $book->id)->assertOk();

    $this->actingAs($buyer)->get(route('cart'))
        ->assertOk()
        ->assertViewIs('buyer.checkout.cart')
        ->assertSee('Judul Dari Server')
        ->assertSee('id="cart-item-'.$book->id.'"', false)
        ->assertSee('data-price="50000"', false);
});

it('serves an empty cart page for a buyer without a cart', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('cart'))->assertOk()->assertViewHas('cart', fn (array $cart) => $cart['count'] === 0);

    expect(Cart::where('user_id', $buyer->id)->exists())->toBeFalse();
});

describe('access control', function () {
    it('requires authentication', function () {
        $book = purchasableBook();

        $this->postJson(route('cart.items.store'), ['book_id' => $book->id])->assertUnauthorized();
        $this->deleteJson(route('cart.items.destroy', $book->id))->assertUnauthorized();
    });

    it('refuses inactive and suspended accounts', function (string $state) {
        $buyer = User::factory()->buyer()->{$state}()->create();

        $this->actingAs($buyer)->postJson(route('cart.items.store'), ['book_id' => purchasableBook()->id])
            ->assertForbidden();

        expect(CartItem::count())->toBe(0);
    })->with(['inactive', 'suspended']);

    it('refuses publishers and administrators', function (string $role) {
        $user = User::factory()->{$role}()->create();
        $book = purchasableBook();

        $this->actingAs($user)->postJson(route('cart.items.store'), ['book_id' => $book->id])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('cart.items.destroy', $book->id))->assertForbidden();

        expect(Cart::count())->toBe(0);
    })->with(['publisher', 'admin']);
});

it('falls back to a redirect for plain form posts', function () {
    $buyer = User::factory()->buyer()->create();
    $book = purchasableBook();

    $this->actingAs($buyer)->post(route('cart.items.store'), ['book_id' => $book->id])->assertRedirect(route('cart'));

    expect(CartItem::count())->toBe(1);
});
