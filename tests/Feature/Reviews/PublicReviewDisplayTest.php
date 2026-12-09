<?php

use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reviews\Concerns\CreatesPurchases;

uses(RefreshDatabase::class, CreatesPurchases::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create(['name' => 'Ahmad Hidayat']);
    $this->publisher = PublisherProfile::factory()->create();
    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Laskar Aksara Pasundan',
        'slug' => 'laskar-aksara-pasundan',
        'author_name' => 'Ayi R. Kurnia',
        'price' => 45000,
    ]);
});

it('shows actual published reviews and aggregates to guests without a submission form', function () {
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    Review::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $this->book->id,
        'order_item_id' => $item->id,
        'rating' => 5,
        'comment' => 'Kisahnya menarik dan mudah dipahami.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);

    $otherUser = User::factory()->buyer()->create(['name' => 'Siti Nurhaliza']);
    Review::factory()->create([
        'user_id' => $otherUser->id,
        'book_id' => $this->book->id,
        'order_item_id' => null,
        'rating' => 4,
        'comment' => 'Ulasan pembeli lain.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);

    $this->get('/buku/laskar-aksara-pasundan')
        ->assertOk()
        ->assertSee('Ulasan Pembaca')
        ->assertSee('2 ulasan')
        ->assertSee('4,5 / 5')
        ->assertSee('Ahmad Hidayat')
        ->assertSee('Kisahnya menarik dan mudah dipahami.')
        ->assertSee('Pembelian Terverifikasi')
        ->assertDontSee('Beri Penilaian')
        ->assertDontSee('Kirim Penilaian');
});

it('excludes hidden reviews from the public list and aggregates', function () {
    $visibleBuyer = User::factory()->buyer()->create(['name' => 'Pembeli Terlihat']);
    $hiddenBuyer = User::factory()->buyer()->create(['name' => 'Pembeli Tersembunyi']);

    Review::factory()->create([
        'user_id' => $visibleBuyer->id,
        'book_id' => $this->book->id,
        'rating' => 5,
        'comment' => 'Ulasan terlihat.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);

    Review::factory()->hidden()->create([
        'user_id' => $hiddenBuyer->id,
        'book_id' => $this->book->id,
        'rating' => 1,
        'comment' => 'Ulasan tersembunyi.',
    ]);

    $this->get('/buku/laskar-aksara-pasundan')
        ->assertOk()
        ->assertSee('1 ulasan')
        ->assertSee('5,0 / 5')
        ->assertSee('Ulasan terlihat.')
        ->assertDontSee('Ulasan tersembunyi.')
        ->assertDontSee('Pembeli Tersembunyi');
});

it('shows a concise empty state instead of fake reviews', function () {
    $this->get('/buku/laskar-aksara-pasundan')
        ->assertOk()
        ->assertSee('Belum ada ulasan untuk buku ini.')
        ->assertSee('0 ulasan');
});

it('keeps each book review list separate', function () {
    $otherBook = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Pendidikan Karakter Sunda',
        'slug' => 'pendidikan-karakter-sunda',
        'price' => 58000,
    ]);

    Review::factory()->create([
        'user_id' => User::factory()->buyer()->create()->id,
        'book_id' => $this->book->id,
        'rating' => 5,
        'comment' => 'Hanya untuk buku pertama.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);

    $this->get('/buku/'.$otherBook->slug)
        ->assertOk()
        ->assertDontSee('Hanya untuk buku pertama.')
        ->assertSee('Belum ada ulasan untuk buku ini.');
});
