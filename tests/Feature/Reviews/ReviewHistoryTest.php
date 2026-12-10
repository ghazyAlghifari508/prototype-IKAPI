<?php

use App\Models\Book;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reviews\Concerns\CreatesPurchases;

uses(RefreshDatabase::class, CreatesPurchases::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();
    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Riwayat Ulasan',
        'slug' => 'buku-riwayat-ulasan',
        'author_name' => 'Penulis Riwayat',
        'price' => 45000,
        'file_path' => 'demo/ebooks/buku-riwayat-ulasan.pdf',
    ]);
});

it('lists the reviews submitted from the order detail page', function () {
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->actingAs($this->buyer)->postJson(route('reviews.store', $order->id), [
        'order_item_id' => $item->id,
        'rating' => 5,
        'comment' => 'Ulasan yang tersimpan di database.',
    ])->assertOk();

    $this->actingAs($this->buyer)
        ->get(route('reviews'))
        ->assertOk()
        ->assertViewIs('buyer.reviews.index')
        ->assertSee('Buku Riwayat Ulasan')
        ->assertSee('Ulasan yang tersimpan di database.')
        ->assertSee($this->book->slug)
        ->assertSee('serverBacked', false);

    $this->actingAs($this->buyer)
        ->get(route('reviews'))
        ->assertViewHas('reviews', fn (array $rows): bool => count($rows) === 1
            && $rows[0]['rating'] === 5
            && $rows[0]['slug'] === 'buku-riwayat-ulasan');
});

it('never shows another buyer reviews', function () {
    $otherBuyer = User::factory()->buyer()->create();
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($otherBuyer, $this->book, $this->publisher);

    Review::factory()->create([
        'user_id' => $otherBuyer->id,
        'book_id' => $this->book->id,
        'order_item_id' => $item->id,
        'rating' => 4,
        'comment' => 'Ulasan milik pembeli lain.',
    ]);

    $this->actingAs($this->buyer)
        ->get(route('reviews'))
        ->assertOk()
        ->assertViewHas('reviews', fn (array $rows): bool => $rows === [])
        ->assertDontSee('Ulasan milik pembeli lain.');
});

it('keeps the author copy of a hidden review in their own history', function () {
    $review = Review::factory()->hidden()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $this->book->id,
        'rating' => 2,
        'comment' => 'Ulasan disembunyikan moderasi.',
    ]);

    $this->actingAs($this->buyer)
        ->get(route('reviews'))
        ->assertOk()
        ->assertSee('Ulasan disembunyikan moderasi.')
        ->assertViewHas('reviews', fn (array $rows): bool => $rows[0]['status'] === 'hidden' && $rows[0]['id'] === 'rev-'.$review->id);
});

it('requires authentication', function () {
    $this->get(route('reviews'))->assertRedirect(route('login'));
});
