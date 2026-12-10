<?php

use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Entitlements\GrantBookEntitlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reviews\Concerns\CreatesPurchases;

uses(RefreshDatabase::class, CreatesPurchases::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->otherBuyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->makeBook = function (array $overrides = []): Book {
        return Book::factory()->published()->create(array_merge([
            'publisher_profile_id' => $this->publisher->id,
            'title' => 'Buku Perpustakaan',
            'slug' => 'buku-perpustakaan-'.uniqid(),
            'author_name' => 'Penulis Perpustakaan',
            'description' => "Paragraf pertama buku ini.\n\nParagraf kedua buku ini.",
            'price' => 45000,
            'page_count' => 120,
            'file_path' => 'demo/ebooks/buku-perpustakaan.pdf',
        ], $overrides));
    };
});

it('shows an empty library for a buyer without purchases', function () {
    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewIs('buyer.library.index')
        ->assertViewHas('books', fn (array $books): bool => $books === [])
        ->assertSee('Belum Ada Buku');
});

it('lists the purchased books from the active entitlements', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertSee($book->title)
        ->assertSee('data-book-id="'.$book->id.'"', false)
        ->assertSee('data-book-slug="'.$book->slug.'"', false)
        ->assertViewHas('counts', fn (array $counts): bool => $counts['all'] === 1 && $counts['unread'] === 1);
});

it('never grants library access without an active entitlement', function () {
    $book = ($this->makeBook)();
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $book->title,
        'book_slug' => $book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', fn (array $books): bool => $books === [])
        ->assertDontSee($book->title);
});

it('hides revoked entitlements and keeps one card per book', function () {
    $book = ($this->makeBook)();
    ['item' => $item] = $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    // Repeated fulfilment for the same user+book is idempotent (unique user/book entitlement).
    $again = app(GrantBookEntitlement::class)
        ->grant($this->buyer->id, $book->id, $item->id);

    expect($again['created'])->toBeFalse()
        ->and(BookEntitlement::query()->where('user_id', $this->buyer->id)->count())->toBe(1);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', fn (array $books): bool => count($books) === 1);

    BookEntitlement::query()->where('user_id', $this->buyer->id)->update([
        'status' => 'revoked',
        'revoked_at' => now(),
    ]);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', fn (array $books): bool => $books === []);
});

it('shows every book of a multiple-book purchase', function () {
    $first = ($this->makeBook)(['title' => 'Buku Satu', 'slug' => 'buku-satu']);
    $second = ($this->makeBook)(['title' => 'Buku Dua', 'slug' => 'buku-dua']);

    ['order' => $order] = $this->finalizedPurchase($this->buyer, $first, $this->publisher);

    $item = OrderItem::factory()->create([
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
        'order_item_id' => $item->id,
    ]);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertSee('Buku Satu')
        ->assertSee('Buku Dua')
        ->assertViewHas('counts', fn (array $counts): bool => $counts['all'] === 2);
});

it('uses the canonical reading state labels and actions', function () {
    $unread = ($this->makeBook)(['title' => 'Buku Belum', 'slug' => 'buku-belum']);
    $reading = ($this->makeBook)(['title' => 'Buku Sedang', 'slug' => 'buku-sedang']);
    $done = ($this->makeBook)(['title' => 'Buku Selesai', 'slug' => 'buku-selesai']);

    $this->finalizedPurchase($this->buyer, $unread, $this->publisher);
    ['item' => $readingItem] = $this->finalizedPurchase($this->buyer, $reading, $this->publisher);
    ['item' => $doneItem] = $this->finalizedPurchase($this->buyer, $done, $this->publisher);

    ReadingProgress::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $reading->id,
        'position' => '2',
        'progress_percent' => 50,
        'last_read_at' => now(),
    ]);

    ReadingProgress::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $done->id,
        'position' => '3',
        'progress_percent' => 100,
        'last_read_at' => now(),
        'completed_at' => now(),
    ]);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertSee('Baca E-Book')
        ->assertSee('Lanjutkan Membaca')
        ->assertSee('Baca Kembali')
        ->assertViewHas('counts', fn (array $counts): bool => $counts['all'] === 3
            && $counts['unread'] === 1
            && $counts['reading'] === 1);
});

it('never leaks another buyer collection', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->otherBuyer, $book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', fn (array $books): bool => $books === [])
        ->assertDontSee($book->title);
});
