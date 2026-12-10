<?php

use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| FL4 / C-14 reading progress and bookmarks (owner: Falih).
| Runs only on the disposable `_test` database through the B4 guard (RefreshDatabase).
*/

uses(RefreshDatabase::class);

function stateBook(array $attributes = []): Book
{
    return Book::factory()->published()->create(array_merge([
        'slug' => 'buku-state-'.fake()->unique()->numerify('####'),
        'page_count' => 268,
    ], $attributes));
}

function stateOwn(User $buyer, Book $book): BookEntitlement
{
    return BookEntitlement::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);
}

/** A buyer who owns a fresh book. @return array{0: User, 1: Book} */
function readerWithBook(array $bookAttributes = []): array
{
    $buyer = User::factory()->buyer()->create();
    $book = stateBook($bookAttributes);
    stateOwn($buyer, $book);

    return [$buyer, $book];
}

function saveProgress(User $buyer, Book $book, array $payload)
{
    return test()->actingAs($buyer)->putJson(route('reader.progress.save', $book->slug), $payload);
}

function addBookmark(User $buyer, Book $book, array $payload)
{
    return test()->actingAs($buyer)->postJson(route('reader.bookmarks.store', $book->slug), $payload);
}

describe('reading progress', function () {
    it('saves the position of an entitled buyer', function () {
        [$buyer, $book] = readerWithBook();

        saveProgress($buyer, $book, ['position' => '42', 'progress_percent' => 16])
            ->assertOk()
            ->assertJson(['ok' => true, 'progress' => ['position' => '42', 'progress_percent' => 16, 'completed' => false]]);

        $row = ReadingProgress::where('user_id', $buyer->id)->where('book_id', $book->id)->firstOrFail();

        expect($row->position)->toBe('42')
            ->and($row->progress_percent)->toBe(16)
            ->and($row->last_read_at)->not->toBeNull()
            ->and($row->completed_at)->toBeNull();
    });

    it('updates the same row instead of adding another one', function () {
        [$buyer, $book] = readerWithBook();

        saveProgress($buyer, $book, ['position' => '10', 'progress_percent' => 4])->assertOk();
        saveProgress($buyer, $book, ['position' => '50', 'progress_percent' => 19])->assertOk();
        saveProgress($buyer, $book, ['position' => '50', 'progress_percent' => 19])->assertOk();

        expect(ReadingProgress::where('user_id', $buyer->id)->count())->toBe(1)
            ->and(ReadingProgress::first()->position)->toBe('50');
    });

    it('marks the book completed at 100 percent and keeps it when the buyer pages back', function () {
        [$buyer, $book] = readerWithBook();

        saveProgress($buyer, $book, ['position' => '268', 'progress_percent' => 100])
            ->assertOk()->assertJsonPath('progress.completed', true);

        $completedAt = ReadingProgress::first()->completed_at;
        expect($completedAt)->not->toBeNull();

        $this->travel(5)->minutes();

        saveProgress($buyer, $book, ['position' => '12', 'progress_percent' => 4])
            ->assertOk()->assertJsonPath('progress.completed', true);

        expect(ReadingProgress::first()->completed_at->equalTo($completedAt))->toBeTrue()
            ->and(ReadingProgress::first()->position)->toBe('12');
    });

    it('does not complete a book below 100 percent', function () {
        [$buyer, $book] = readerWithBook();

        saveProgress($buyer, $book, ['position' => '267', 'progress_percent' => 99])->assertOk();

        expect(ReadingProgress::first()->completed_at)->toBeNull();
    });

    it('rejects invalid input', function (array $payload, string $field) {
        [$buyer, $book] = readerWithBook();

        saveProgress($buyer, $book, $payload)->assertStatus(422)->assertJsonValidationErrors($field);

        expect(ReadingProgress::count())->toBe(0);
    })->with([
        'missing position' => [['progress_percent' => 10], 'position'],
        'missing percent' => [['position' => '5'], 'progress_percent'],
        'zero page' => [['position' => '0', 'progress_percent' => 10], 'position'],
        'negative page' => [['position' => '-3', 'progress_percent' => 10], 'position'],
        'text page' => [['position' => 'bab-1', 'progress_percent' => 10], 'position'],
        'decimal page' => [['position' => '1.5', 'progress_percent' => 10], 'position'],
        'script page' => [['position' => '1);alert(1', 'progress_percent' => 10], 'position'],
        'huge page' => [['position' => '1000000', 'progress_percent' => 10], 'position'],
        'percent below 0' => [['position' => '5', 'progress_percent' => -1], 'progress_percent'],
        'percent above 100' => [['position' => '5', 'progress_percent' => 101], 'progress_percent'],
        'text percent' => [['position' => '5', 'progress_percent' => 'banyak'], 'progress_percent'],
    ]);

    it('rejects a page beyond the end of the book', function () {
        [$buyer, $book] = readerWithBook(['page_count' => 100]);

        saveProgress($buyer, $book, ['position' => '101', 'progress_percent' => 100])
            ->assertStatus(422)->assertJsonValidationErrors('position');
        saveProgress($buyer, $book, ['position' => '100', 'progress_percent' => 100])->assertOk();
    });

    it('accepts any page when the page count is unknown', function () {
        [$buyer, $book] = readerWithBook(['page_count' => null]);

        saveProgress($buyer, $book, ['position' => '900', 'progress_percent' => 50])->assertOk();
    });

    it('keeps each buyers progress separate', function () {
        [$a, $book] = readerWithBook();
        $b = User::factory()->buyer()->create();
        stateOwn($b, $book);

        saveProgress($a, $book, ['position' => '10', 'progress_percent' => 4])->assertOk();
        saveProgress($b, $book, ['position' => '200', 'progress_percent' => 75])->assertOk();

        expect(ReadingProgress::where('user_id', $a->id)->first()->position)->toBe('10')
            ->and(ReadingProgress::where('user_id', $b->id)->first()->position)->toBe('200');
    });

    it('ignores a user id sent by the browser', function () {
        [$buyer, $book] = readerWithBook();
        $other = User::factory()->buyer()->create();

        saveProgress($buyer, $book, ['position' => '5', 'progress_percent' => 2, 'user_id' => $other->id, 'book_id' => 999])
            ->assertOk();

        expect(ReadingProgress::where('user_id', $other->id)->count())->toBe(0)
            ->and(ReadingProgress::where('user_id', $buyer->id)->where('book_id', $book->id)->count())->toBe(1);
    });

    it('is refused without an active entitlement and writes nothing', function (string $case) {
        $buyer = User::factory()->buyer()->create();
        $book = stateBook();

        match ($case) {
            'none' => null,
            'revoked' => BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]),
            'someone_else' => stateOwn(User::factory()->buyer()->create(), $book),
        };

        saveProgress($buyer, $book, ['position' => '5', 'progress_percent' => 2])
            ->assertForbidden()
            ->assertJson(['ok' => false, 'code' => 'entitlement_required']);

        expect(ReadingProgress::count())->toBe(0);
    })->with(['none', 'revoked', 'someone_else']);

    it('answers 404 for an unknown book and hides unpublished ones', function () {
        $buyer = User::factory()->buyer()->create();
        $draft = stateBook(['status' => 'draft']);

        $this->actingAs($buyer)->putJson(route('reader.progress.save', 'tidak-ada'), ['position' => '5', 'progress_percent' => 2])->assertNotFound();
        saveProgress($buyer, $draft, ['position' => '5', 'progress_percent' => 2])->assertNotFound();
    });

    it('requires authentication', function () {
        $book = stateBook();

        $this->putJson(route('reader.progress.save', $book->slug), ['position' => '5', 'progress_percent' => 2])->assertUnauthorized();
    });
});

describe('bookmarks', function () {
    it('adds a bookmark for an entitled buyer', function () {
        [$buyer, $book] = readerWithBook();

        addBookmark($buyer, $book, ['position' => '41', 'label' => 'Bab 3: Hulu Cimanuk'])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('bookmark.page', 41)
            ->assertJsonPath('bookmark.chapter', 'Bab 3: Hulu Cimanuk');

        $row = Bookmark::where('user_id', $buyer->id)->firstOrFail();
        expect($row->book_id)->toBe($book->id)->and($row->position)->toBe('41')->and($row->label)->toBe('Bab 3: Hulu Cimanuk');
    });

    it('accepts a bookmark without a label', function () {
        [$buyer, $book] = readerWithBook();

        addBookmark($buyer, $book, ['position' => '7'])->assertCreated()->assertJsonPath('bookmark.chapter', '');
        addBookmark($buyer, $book, ['position' => '8', 'label' => null])->assertCreated();
    });

    it('rejects a duplicate page with 409 and keeps a single row', function () {
        [$buyer, $book] = readerWithBook();

        addBookmark($buyer, $book, ['position' => '41', 'label' => 'A'])->assertCreated();
        addBookmark($buyer, $book, ['position' => '41', 'label' => 'B'])
            ->assertStatus(409)
            ->assertJson(['ok' => false, 'code' => 'bookmark_exists']);

        expect(Bookmark::count())->toBe(1)->and(Bookmark::first()->label)->toBe('A');
    });

    it('allows the same page for different books and different buyers', function () {
        [$a, $book] = readerWithBook();
        $b = User::factory()->buyer()->create();
        stateOwn($b, $book);
        $otherBook = stateBook();
        stateOwn($a, $otherBook);

        addBookmark($a, $book, ['position' => '5'])->assertCreated();
        addBookmark($b, $book, ['position' => '5'])->assertCreated();
        addBookmark($a, $otherBook, ['position' => '5'])->assertCreated();

        expect(Bookmark::count())->toBe(3);
    });

    it('rejects invalid input', function (array $payload, string $field) {
        [$buyer, $book] = readerWithBook();

        addBookmark($buyer, $book, $payload)->assertStatus(422)->assertJsonValidationErrors($field);

        expect(Bookmark::count())->toBe(0);
    })->with([
        'missing position' => [['label' => 'x'], 'position'],
        'text position' => [['position' => 'halaman satu'], 'position'],
        'zero position' => [['position' => '0'], 'position'],
        'script position' => [['position' => '1)"><script>'], 'position'],
        'long label' => [['position' => '5', 'label' => str_repeat('a', 101)], 'label'],
    ]);

    it('rejects a page beyond the end of the book', function () {
        [$buyer, $book] = readerWithBook(['page_count' => 50]);

        addBookmark($buyer, $book, ['position' => '51'])->assertStatus(422)->assertJsonValidationErrors('position');
    });

    it('is refused without an active entitlement and writes nothing', function (string $case) {
        $buyer = User::factory()->buyer()->create();
        $book = stateBook();

        if ($case === 'revoked') {
            BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);
        }

        addBookmark($buyer, $book, ['position' => '5'])->assertForbidden()->assertJson(['code' => 'entitlement_required']);

        expect(Bookmark::count())->toBe(0);
    })->with(['none', 'revoked']);

    it('removes only the buyers own bookmark of that book', function () {
        [$buyer, $book] = readerWithBook();
        $mine = Bookmark::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '5']);

        $this->actingAs($buyer)->deleteJson(route('reader.bookmarks.destroy', [$book->slug, $mine->id]))
            ->assertOk()->assertJson(['ok' => true]);

        expect(Bookmark::count())->toBe(0);

        // Idempotent: removing it again is not an error.
        $this->actingAs($buyer)->deleteJson(route('reader.bookmarks.destroy', [$book->slug, $mine->id]))->assertOk();
    });

    it('never removes another buyers bookmark', function () {
        [$owner, $book] = readerWithBook();
        $attacker = User::factory()->buyer()->create();
        stateOwn($attacker, $book);
        $victims = Bookmark::factory()->create(['user_id' => $owner->id, 'book_id' => $book->id, 'position' => '5']);

        $this->actingAs($attacker)->deleteJson(route('reader.bookmarks.destroy', [$book->slug, $victims->id]))->assertOk();

        expect(Bookmark::whereKey($victims->id)->exists())->toBeTrue();
    });

    it('does not remove a bookmark through the url of a different book', function () {
        [$buyer, $book] = readerWithBook();
        $otherBook = stateBook();
        stateOwn($buyer, $otherBook);
        $mine = Bookmark::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '5']);

        $this->actingAs($buyer)->deleteJson(route('reader.bookmarks.destroy', [$otherBook->slug, $mine->id]))->assertOk();

        expect(Bookmark::whereKey($mine->id)->exists())->toBeTrue();
    });

    it('refuses to remove a bookmark once the entitlement is revoked', function () {
        $buyer = User::factory()->buyer()->create();
        $book = stateBook();
        BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);
        $mine = Bookmark::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '5']);

        $this->actingAs($buyer)->deleteJson(route('reader.bookmarks.destroy', [$book->slug, $mine->id]))->assertForbidden();

        expect(Bookmark::whereKey($mine->id)->exists())->toBeTrue();
    });

    it('requires authentication', function () {
        $book = stateBook();

        $this->postJson(route('reader.bookmarks.store', $book->slug), ['position' => '5'])->assertUnauthorized();
        $this->deleteJson(route('reader.bookmarks.destroy', [$book->slug, 1]))->assertUnauthorized();
    });
});

describe('reader page data', function () {
    it('embeds the buyers own bookmarks sorted by page, and not anyone elses', function () {
        [$buyer, $book] = readerWithBook();
        $other = User::factory()->buyer()->create();
        stateOwn($other, $book);

        Bookmark::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '43', 'label' => 'Milik Saya Dua']);
        Bookmark::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '9', 'label' => 'Milik Saya Satu']);
        Bookmark::factory()->create(['user_id' => $other->id, 'book_id' => $book->id, 'position' => '77', 'label' => 'Milik Orang Lain']);

        $response = $this->actingAs($buyer)->get(route('reader', $book->slug))->assertOk();

        $response->assertSee('Milik Saya Satu')->assertSee('Milik Saya Dua')->assertDontSee('Milik Orang Lain');

        expect(strpos($response->getContent(), 'Milik Saya Satu'))->toBeLessThan(strpos($response->getContent(), 'Milik Saya Dua'));
    });

    it('embeds the resume page and the real page count', function () {
        [$buyer, $book] = readerWithBook(['page_count' => 312]);
        ReadingProgress::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id, 'position' => '42', 'progress_percent' => 13]);

        $this->actingAs($buyer)->get(route('reader', $book->slug))
            ->assertOk()
            ->assertSee('"resumePage":42', false)
            ->assertSee('"totalPages":312', false);
    });

    it('has no resume page for a buyer who has not started', function () {
        [$buyer, $book] = readerWithBook();

        $this->actingAs($buyer)->get(route('reader', $book->slug))
            ->assertOk()
            ->assertSee('"resumePage":null', false);
    });

    it('cannot be broken out of by a bookmark label', function () {
        [$buyer, $book] = readerWithBook();
        Bookmark::factory()->create([
            'user_id' => $buyer->id,
            'book_id' => $book->id,
            'position' => '5',
            'label' => '</script><script>alert(1)</script>',
        ]);

        $this->actingAs($buyer)->get(route('reader', $book->slug))
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false);
    });

    it('points the page at the progress and bookmark endpoints of the same book', function () {
        [$buyer, $book] = readerWithBook();

        $response = $this->actingAs($buyer)->get(route('reader', $book->slug))->assertOk();

        // Relative paths, exactly: an absolute APP_URL address would be cross-origin when the page is
        // opened through another host name, and the same-origin HTTP helper would refuse it.
        $path = fn (string $name) => str_replace('/', '\/', route($name, $book->slug, false));

        $response->assertSee('"progress":"'.$path('reader.progress.save').'"', false)
            ->assertSee('"bookmarks":"'.$path('reader.bookmarks.store').'"', false);
    });
});
