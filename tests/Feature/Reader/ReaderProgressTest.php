<?php

use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\PublisherProfile;
use App\Models\ReadingProgress;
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
            'title' => 'Buku Reader',
            'slug' => 'buku-reader-'.uniqid(),
            'author_name' => 'Penulis Reader',
            'description' => "Paragraf pembuka buku ini.\n\nParagraf lanjutan buku ini.",
            'price' => 45000,
            'page_count' => 120,
            'file_path' => 'demo/ebooks/buku-reader.pdf',
        ], $overrides));
    };
});

it('renders the reader for an entitled buyer with that book content', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $response = $this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->assertOk();

    $response->assertViewIs('buyer.reader.show')
        ->assertViewHas('book', fn (array $payload): bool => $payload['id'] === $book->id && $payload['title'] === $book->title)
        ->assertViewHas('progress', function (array $progress): bool {
            return $progress['position'] === 1
                && $progress['progress_percent'] === 0
                && $progress['total_pages'] >= 2;
        })
        ->assertSee($book->title)
        ->assertSee('Simpan Progress');
});

it('denies guests and buyers without an entitlement', function () {
    $book = ($this->makeBook)();

    $this->get(route('reader', ['book' => $book->slug]))->assertRedirect(route('login'));

    $this->actingAs($this->otherBuyer)->get(route('reader', ['book' => $book->slug]))->assertForbidden();
});

it('returns 404 for an unknown or unpublished book', function () {
    $draft = ($this->makeBook)(['status' => 'draft', 'published_at' => null]);

    $this->actingAs($this->buyer)->get(route('reader', ['book' => 'tidak-ada']))->assertNotFound();
    $this->actingAs($this->buyer)->get(route('reader', ['book' => $draft->slug]))->assertNotFound();
});

it('gives every book its own page list and page count', function () {
    $short = ($this->makeBook)(['title' => 'Buku Pendek', 'slug' => 'buku-pendek', 'description' => 'Satu paragraf saja.']);
    $long = ($this->makeBook)([
        'title' => 'Buku Panjang',
        'slug' => 'buku-panjang',
        'description' => str_repeat('Kalimat panjang untuk buku ini. ', 120)."\n\n".str_repeat('Paragraf kedua yang juga panjang. ', 120),
    ]);

    foreach ([$short, $long] as $book) {
        $this->finalizedPurchase($this->buyer, $book, $this->publisher);
    }

    $shortPages = $this->actingAs($this->buyer)->get(route('reader', ['book' => $short->slug]))->viewData('pages');
    $longPages = $this->actingAs($this->buyer)->get(route('reader', ['book' => $long->slug]))->viewData('pages');

    expect(count($longPages))->toBeGreaterThan(count($shortPages))
        ->and(collect($shortPages)->pluck('contentHtml')->implode(''))->toContain('Satu paragraf saja')
        ->and(collect($shortPages)->pluck('contentHtml')->implode(''))->not->toContain('Kalimat panjang untuk buku ini');
});

it('saves, updates and reloads the reading position through the backend', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $saved = $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), [
        'position' => 2,
    ])->assertOk()->json('data');

    expect($saved['position'])->toBe(2)
        ->and($saved['total_pages'])->toBe($total)
        ->and($saved['progress_percent'])->toBe((int) round(2 / $total * 100));

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), [
        'position' => 3,
    ])->assertOk();

    expect(ReadingProgress::query()->where('user_id', $this->buyer->id)->count())->toBe(1)
        ->and(ReadingProgress::query()->firstOrFail()->position)->toBe('3');

    $this->actingAs($this->buyer)
        ->getJson(route('reader.progress', ['book' => $book->slug]))
        ->assertOk()
        ->assertJsonPath('data.position', 3);

    $this->actingAs($this->buyer)
        ->get(route('reader', ['book' => $book->slug]))
        ->assertOk()
        ->assertViewHas('progress', fn (array $progress): bool => $progress['position'] === 3);
});

it('rejects invalid positions and books without entitlement', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), ['position' => 0])
        ->assertStatus(422)
        ->assertJsonValidationErrors('position');

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), ['position' => $total + 1])
        ->assertStatus(422)
        ->assertJsonValidationErrors('position');

    $this->actingAs($this->otherBuyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), ['position' => 1])
        ->assertForbidden();

    $this->actingAs($this->otherBuyer)->getJson(route('reader.progress', ['book' => $book->slug]))->assertForbidden();

    expect(ReadingProgress::query()->count())->toBe(0);
});

it('marks completion on the final page and keeps completion when rereading', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), ['position' => $total])
        ->assertOk()
        ->assertJsonPath('data.progress_percent', 100)
        ->assertJsonPath('data.completed', true);

    $completedAt = ReadingProgress::query()->firstOrFail()->completed_at;

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), ['position' => 1])
        ->assertOk()
        ->assertJsonPath('data.completed', true)
        ->assertJsonPath('data.progress_percent', (int) round(1 / $total * 100));

    expect(ReadingProgress::query()->firstOrFail()->completed_at->equalTo($completedAt))->toBeTrue();
});

it('keeps progress independent per user and per book', function () {
    $first = ($this->makeBook)(['slug' => 'buku-progress-satu']);
    $second = ($this->makeBook)(['slug' => 'buku-progress-dua']);

    foreach ([$first, $second] as $book) {
        $this->finalizedPurchase($this->buyer, $book, $this->publisher);
        $this->finalizedPurchase($this->otherBuyer, $book, $this->publisher);
    }

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $first->slug]), ['position' => 2])->assertOk();
    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $second->slug]), ['position' => 3])->assertOk();
    $this->actingAs($this->otherBuyer)->putJson(route('reader.progress.update', ['book' => $first->slug]), ['position' => 1])->assertOk();

    $rows = ReadingProgress::query()->get()->keyBy(fn (ReadingProgress $row): string => $row->user_id.':'.$row->book_id);

    expect((int) $rows[$this->buyer->id.':'.$first->id]->position)->toBe(2)
        ->and((int) $rows[$this->buyer->id.':'.$second->id]->position)->toBe(3)
        ->and((int) $rows[$this->otherBuyer->id.':'.$first->id]->position)->toBe(1);
});

it('reports the saved progress through the library endpoint', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), [
        'position' => $total,
    ])->assertOk();

    $this->actingAs($this->buyer)
        ->getJson(route('library.progress'))
        ->assertOk()
        ->assertJsonPath('data.items.0.book_id', $book->id)
        ->assertJsonPath('data.items.0.progress_percent', 100)
        ->assertJsonPath('data.items.0.total_pages', $total);
});

it('shows the saved percentage in the library page', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $total = count($this->actingAs($this->buyer)->get(route('reader', ['book' => $book->slug]))->viewData('pages'));

    $this->actingAs($this->buyer)->putJson(route('reader.progress.update', ['book' => $book->slug]), [
        'position' => 2,
    ])->assertOk();

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', function (array $books) use ($total): bool {
            return $books[0]['progress'] === (int) round(2 / $total * 100)
                && $books[0]['position'] === 2
                && $books[0]['status'] === 'reading'
                && $books[0]['page_count'] === $total;
        });
});

it('shows unread for a book without progress record', function () {
    $book = ($this->makeBook)();
    $this->finalizedPurchase($this->buyer, $book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('library'))
        ->assertOk()
        ->assertViewHas('books', fn (array $books): bool => $books[0]['status'] === 'unread' && $books[0]['progress'] === 0);

    expect(BookEntitlement::query()->where('user_id', $this->buyer->id)->count())->toBe(1);
});
