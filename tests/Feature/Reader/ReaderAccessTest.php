<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

/*
| FL3 entitlement-gated reader and protected e-book delivery (owner: Falih).
| Runs only on the disposable `_test` database through the B4 guard (RefreshDatabase).
| Files go to a faked private disk, never to the real storage directory.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

/** A published book whose file exists on the private disk. */
function readableBook(array $attributes = [], string $contents = '%PDF-1.4 fake e-book'): Book
{
    $book = Book::factory()->published()->create(array_merge([
        'slug' => 'buku-baca-'.fake()->unique()->numerify('####'),
        'file_path' => 'books/'.fake()->unique()->numerify('########').'.pdf',
    ], $attributes));

    if ($book->file_path !== null) {
        Storage::disk('local')->put($book->file_path, $contents);
    }

    return $book;
}

function ownBook(User $buyer, Book $book): BookEntitlement
{
    return BookEntitlement::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);
}

describe('reader page', function () {
    it('opens for a buyer with an active entitlement', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();
        ownBook($buyer, $book);

        $this->actingAs($buyer)->get(route('reader', $book->slug))
            ->assertOk()
            ->assertViewIs('buyer.reader.show');
    });

    it('is forbidden for a buyer without an entitlement', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();

        $this->actingAs($buyer)->get(route('reader', $book->slug))->assertForbidden();
    });

    it('does not accept another buyers entitlement', function () {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $book = readableBook();
        ownBook($owner, $book);

        $this->actingAs($other)->get(route('reader', $book->slug))->assertForbidden();
    });

    it('is forbidden once the entitlement is revoked', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();
        BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);

        $this->actingAs($buyer)->get(route('reader', $book->slug))->assertForbidden();
    });

    it('answers 404 for an unknown book', function () {
        $buyer = User::factory()->buyer()->create();

        $this->actingAs($buyer)->get(route('reader', 'tidak-ada'))->assertNotFound();
    });

    it('hides unpublished books from buyers who do not own them', function (string $state) {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook(['status' => $state]);

        // 404, not 403: a 403 would reveal that this unpublished slug exists.
        $this->actingAs($buyer)->get(route('reader', $book->slug))->assertNotFound();
    })->with(['draft', 'taken_down', 'archived']);

    it('keeps taken-down and archived books readable for owners', function (string $state) {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook(['status' => $state]);
        ownBook($buyer, $book);

        expect($book->fresh()->status)->toBe(BookStatus::from($state));

        $this->actingAs($buyer)->get(route('reader', $book->slug))->assertOk();
    })->with(['taken_down', 'archived']);

    it('redirects guests to the login page', function () {
        $book = readableBook();

        $this->get(route('reader', $book->slug))->assertRedirect();
    });

    it('refuses publishers and administrators who have no entitlement', function (string $role) {
        $user = User::factory()->{$role}()->create();
        $book = readableBook();

        $this->actingAs($user)->get(route('reader', $book->slug))->assertForbidden();
    })->with(['publisher', 'admin']);

    it('refuses suspended accounts even with an entitlement', function () {
        $buyer = User::factory()->buyer()->suspended()->create();
        $book = readableBook();
        ownBook($buyer, $book);

        // The `active` middleware signs the account out and redirects with a message.
        $this->actingAs($buyer)->get(route('reader', $book->slug))->assertRedirect();
        $this->assertGuest();
    });

    it('answers JSON clients with a machine-readable code', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();

        $this->actingAs($buyer)->getJson(route('reader', $book->slug))
            ->assertForbidden()
            ->assertJson(['ok' => false, 'code' => 'entitlement_required']);
    });

    it('never puts the storage path of the e-book in the page', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();
        ownBook($buyer, $book);

        $this->actingAs($buyer)->get(route('reader', $book->slug))
            ->assertOk()
            ->assertDontSee($book->file_path);
    });
});

describe('protected file', function () {
    it('streams the file to the entitled buyer with private headers', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook([], 'isi-buku-rahasia');
        ownBook($buyer, $book);

        $response = $this->actingAs($buyer)->get(route('reader.file', $book->slug))->assertOk();

        expect($response->streamedContent())->toBe('isi-buku-rahasia')
            ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($response->headers->get('Content-Disposition'))->toContain('inline')->toContain($book->slug.'.pdf')
            ->and($response->headers->get('Content-Disposition'))->not->toContain($book->file_path);
    });

    it('refuses a buyer without an entitlement and sends no file content', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook([], 'isi-buku-rahasia');

        $response = $this->actingAs($buyer)->get(route('reader.file', $book->slug))->assertForbidden();

        expect($response->getContent())->not->toContain('isi-buku-rahasia');
    });

    it('refuses a revoked entitlement', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook();
        BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);

        $this->actingAs($buyer)->get(route('reader.file', $book->slug))->assertForbidden();
    });

    it('refuses another buyers entitlement', function () {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $book = readableBook();
        ownBook($owner, $book);

        $this->actingAs($other)->get(route('reader.file', $book->slug))->assertForbidden();
    });

    it('requires authentication', function () {
        $book = readableBook();

        $this->get(route('reader.file', $book->slug))->assertRedirect();
        $this->getJson(route('reader.file', $book->slug))->assertUnauthorized();
    });

    it('answers 404 asset_missing when the file is gone, but still refuses non-owners first', function () {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $book = readableBook();
        ownBook($owner, $book);
        Storage::disk('local')->delete($book->file_path);

        $this->actingAs($owner)->getJson(route('reader.file', $book->slug))
            ->assertNotFound()
            ->assertJson(['ok' => false, 'code' => 'asset_missing']);

        // A buyer without an entitlement learns nothing about the missing file.
        $this->actingAs($other)->getJson(route('reader.file', $book->slug))->assertForbidden();
    });

    it('answers 404 when the book has no file at all', function () {
        $buyer = User::factory()->buyer()->create();
        $book = readableBook(['file_path' => null]);
        ownBook($buyer, $book);

        $this->actingAs($buyer)->get(route('reader.file', $book->slug))->assertNotFound();
    });

    it('does not follow a path that escapes the private disk', function () {
        $buyer = User::factory()->buyer()->create();
        // Not created through readableBook(): the fake disk itself refuses to write this path.
        $book = Book::factory()->published()->create(['file_path' => '../../.env']);
        ownBook($buyer, $book);

        $this->actingAs($buyer)->get(route('reader.file', $book->slug))->assertNotFound();
    });

    it('does not expose the file through the public storage disk or a static url', function () {
        $book = readableBook();
        $buyer = User::factory()->buyer()->create();

        expect(Storage::disk('public')->exists($book->file_path))->toBeFalse();

        // Not served as a static asset either. Laravel's private-disk route only honours signed
        // URLs, and this app never issues one, so an unsigned request is refused.
        $response = $this->actingAs($buyer)->get('/storage/'.$book->file_path);

        expect($response->getStatusCode())->toBeIn([403, 404])
            ->and($response->getContent())->not->toContain('%PDF-1.4 fake e-book');
    });
});
