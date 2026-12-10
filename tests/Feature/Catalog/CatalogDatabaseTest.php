<?php

use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->publisher = PublisherProfile::factory()->create(['publisher_name' => 'Kiblat Buku Utama']);

    $this->makeBook = function (array $overrides = [], ?PublisherProfile $publisher = null): Book {
        return Book::factory()->published()->create(array_merge([
            'publisher_profile_id' => ($publisher ?? $this->publisher)->id,
            'title' => 'Buku Katalog',
            'slug' => 'buku-katalog-'.uniqid(),
            'author_name' => 'Penulis Katalog',
            'description' => 'Paragraf sinopsis pertama dari database.',
            'price' => 45000,
            'page_count' => 220,
            'file_path' => 'demo/ebooks/buku-katalog.pdf',
        ], $overrides));
    };
});

it('lists only published books from MySQL', function () {
    $published = ($this->makeBook)(['title' => 'Buku Terbit']);
    ($this->makeBook)(['title' => 'Buku Draf', 'status' => 'draft', 'published_at' => null]);
    ($this->makeBook)(['title' => 'Buku Ditarik', 'status' => 'taken_down']);

    $this->get('/katalog')
        ->assertOk()
        ->assertViewIs('buyer.catalog.index')
        ->assertSee('Buku Terbit')
        ->assertSee('data-book-id="'.$published->id.'"', false)
        ->assertDontSee('Buku Draf')
        ->assertDontSee('Buku Ditarik');
});

it('serves the book detail from the database record', function () {
    $book = ($this->makeBook)(['title' => 'Laskar Aksara Pasundan', 'slug' => 'laskar-aksara-pasundan']);

    $this->get('/buku/'.$book->slug)
        ->assertOk()
        ->assertViewIs('buyer.books.show')
        ->assertViewHas('book', fn (array $payload): bool => $payload['id'] === $book->id
            && $payload['title'] === 'Laskar Aksara Pasundan')
        ->assertSee('Paragraf sinopsis pertama dari database.')
        ->assertSee('220 halaman')
        ->assertSee('data-book-id="'.$book->id.'"', false);
});

it('returns 404 for unknown and unpublished slugs', function () {
    $draft = ($this->makeBook)(['slug' => 'buku-draf', 'status' => 'draft', 'published_at' => null]);

    $this->get('/buku/tidak-ada-sama-sekali')->assertNotFound();
    $this->get('/buku/'.$draft->slug)->assertNotFound();
});

it('selects related books from the database without the current book or duplicates', function () {
    $category = Category::factory()->create(['name' => 'Sastra & Fiksi', 'slug' => 'sastra-fiksi']);
    $other = PublisherProfile::factory()->create();

    $current = ($this->makeBook)(['title' => 'Buku Utama', 'slug' => 'buku-utama']);
    $current->categories()->attach($category->id, ['is_primary' => true]);

    $sameCategory = collect();

    foreach (range(1, 5) as $index) {
        $book = ($this->makeBook)(['title' => 'Kategori '.$index], $index % 2 === 0 ? $other : $this->publisher);
        $book->categories()->attach($category->id, ['is_primary' => true]);
        $sameCategory->push($book);
    }

    $this->get('/buku/'.$current->slug)
        ->assertOk()
        ->assertViewHas('relatedBooks', function (array $rows) use ($current): bool {
            $ids = array_column($rows, 'id');

            return count($rows) === 4
                && count($ids) === count(array_unique($ids))
                && ! in_array($current->id, $ids, true);
        })
        ->assertSee('Buku Terkait')
        ->assertSee('Kategori 1')
        ->assertDontSee('Daftar buku terkait hanya ada untuk buku yang');
});

it('hides the related section when no other book is published', function () {
    $book = ($this->makeBook)(['title' => 'Satu-satunya Buku']);

    $this->get('/buku/'.$book->slug)
        ->assertOk()
        ->assertViewHas('relatedBooks', fn (array $rows): bool => $rows === [])
        ->assertDontSee('Buku Terkait');
});

it('shows database books in the home shelves and drops the fixture ids', function () {
    $book = ($this->makeBook)(['title' => 'Buku Beranda', 'price' => 45000]);

    $this->get('/')
        ->assertOk()
        ->assertViewIs('buyer.home')
        ->assertViewHas('home', function (array $home) use ($book): bool {
            $rows = collect($home['shelves'])->flatMap(fn (array $shelf) => $shelf['books']);

            return $rows->contains(fn (array $row): bool => $row['id'] === $book->id);
        })
        ->assertSee('data-book-id="'.$book->id.'"', false)
        ->assertDontSee('pride-and-prejudice');
});

it('uses the canonical published-review aggregate on the catalog and the detail page', function () {
    $book = ($this->makeBook)(['slug' => 'buku-agregat']);
    $firstBuyer = User::factory()->buyer()->create(['name' => 'Ahmad Hidayat']);
    $secondBuyer = User::factory()->buyer()->create(['name' => 'Siti Nurhaliza']);

    Review::factory()->create([
        'user_id' => $firstBuyer->id,
        'book_id' => $book->id,
        'rating' => 5,
        'comment' => 'Ulasan lima bintang.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);
    Review::factory()->create([
        'user_id' => $secondBuyer->id,
        'book_id' => $book->id,
        'rating' => 4,
        'comment' => 'Ulasan empat bintang.',
        'status' => ReviewStatus::Published,
        'published_at' => now(),
    ]);
    Review::factory()->hidden()->create([
        'user_id' => User::factory()->buyer()->create()->id,
        'book_id' => $book->id,
        'rating' => 1,
        'comment' => 'Ulasan tersembunyi.',
    ]);

    $this->get('/katalog')
        ->assertOk()
        ->assertViewHas('catalog', function (array $catalog) use ($book): bool {
            $row = collect($catalog['books'])->firstWhere('id', $book->id);

            return $row !== null && $row['rating'] === 4.5 && $row['reviews'] === 2;
        });

    $this->get('/buku/'.$book->slug)
        ->assertOk()
        ->assertSee('4,5 / 5')
        ->assertSee('2 ulasan')
        ->assertSee('AH')
        ->assertSee('Ulasan lima bintang.')
        ->assertDontSee('Ulasan tersembunyi.');
});

it('serves the preview page for a database book and 404 otherwise', function () {
    $book = ($this->makeBook)(['slug' => 'buku-cuplikan']);

    $this->get('/buku/'.$book->slug.'/cuplikan')
        ->assertOk()
        ->assertViewIs('buyer.books.preview')
        ->assertViewHas('book')
        ->assertSee('data-book-id="'.$book->id.'"', false)
        ->assertSee('"bookId":'.$book->id, false);

    $this->get('/buku/tidak-ada/cuplikan')->assertNotFound();
});
