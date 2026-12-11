<?php

use App\Models\Book;
use App\Models\Bookmark;
use App\Models\PublisherProfile;
use App\Models\User;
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
            'title' => 'Buku Penanda',
            'slug' => 'buku-penanda-'.uniqid(),
            'author_name' => 'Penulis Penanda',
            'description' => "Paragraf pembuka buku ini.\n\nParagraf lanjutan buku ini.",
            'price' => 45000,
            'page_count' => 120,
            'file_path' => 'demo/ebooks/buku-penanda.pdf',
        ], $overrides));
    };
});

it('stores a bookmark with a server-derived label and serves it on the reader page', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $response = $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 2])
        ->assertOk();

    $bookmark = $response->json('data.bookmark');

    expect($bookmark['page'])->toBe(2)
        ->and($bookmark['chapter'])->not->toBeEmpty()
        ->and($response->json('data.bookmarks'))->toHaveCount(1);

    expect(Bookmark::query()->where('user_id', $this->buyer->id)->where('book_id', $book->id)->count())->toBe(1)
        ->and(Bookmark::query()->firstOrFail()->label)->toBe($bookmark['chapter']);

    $this->actingAs($this->buyer)
        ->get(route('reader', ['book' => $book->slug]))
        ->assertOk()
        ->assertViewHas('bookmarks', fn (array $bookmarks): bool => count($bookmarks) === 1
            && $bookmarks[0]['page'] === 2
            && $bookmarks[0]['chapter'] === $bookmark['chapter']);
});

it('keeps one row when the same page is bookmarked twice', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 1])
        ->assertOk();
    $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 1])
        ->assertOk()
        ->assertJsonPath('data.bookmarks', fn (array $bookmarks): bool => count($bookmarks) === 1);

    expect(Bookmark::query()->where('user_id', $this->buyer->id)->count())->toBe(1);
});

it('deletes only the owner bookmark', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);
    $this->finalizedPurchase($this->otherBuyer, $book, $this->publisher);

    Bookmark::factory()->create([
        'user_id' => $this->buyer->id,
        'book_id' => $book->id,
        'position' => 2,
        'label' => 'Penanda Pembeli',
    ]);
    Bookmark::factory()->create([
        'user_id' => $this->otherBuyer->id,
        'book_id' => $book->id,
        'position' => 2,
        'label' => 'Penanda Lain',
    ]);

    $this->actingAs($this->buyer)
        ->deleteJson(route('reader.bookmarks.destroy', ['book' => $book->slug, 'position' => 2]))
        ->assertOk()
        ->assertJsonPath('data.bookmarks', []);

    expect(Bookmark::query()->where('user_id', $this->buyer->id)->count())->toBe(0)
        ->and(Bookmark::query()->where('user_id', $this->otherBuyer->id)->count())->toBe(1);
});

it('rejects invalid positions and buyers without entitlement', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 0])
        ->assertStatus(422)
        ->assertJsonValidationErrors('position');

    $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => $total + 1])
        ->assertStatus(422)
        ->assertJsonValidationErrors('position');

    $stranger = User::factory()->buyer()->create();
    $this->actingAs($stranger)
        ->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 1])
        ->assertForbidden();
    $this->actingAs($stranger)
        ->deleteJson(route('reader.bookmarks.destroy', ['book' => $book->slug, 'position' => 1]))
        ->assertForbidden();

    auth()->forgetGuards();
    $this->postJson(route('reader.bookmarks.store', ['book' => $book->slug]), ['position' => 1])
        ->assertUnauthorized();

    $this->actingAs($this->buyer)
        ->postJson(route('reader.bookmarks.store', ['book' => 'slug-tidak-ada']), ['position' => 1])
        ->assertNotFound();

    expect(Bookmark::query()->count())->toBe(0);
});
