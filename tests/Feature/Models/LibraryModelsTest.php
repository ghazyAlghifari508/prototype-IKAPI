<?php

use App\Enums\EntitlementStatus;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('links entitlement to buyer, book and source order item', function () {
    $buyer = $this->makeUser('library@test.local');
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);
    $entitlement = $this->makeEntitlement($buyer, $book, $item);

    $model = BookEntitlement::findOrFail($entitlement);

    expect($model->user->id)->toBe($buyer)
        ->and($model->book->id)->toBe($book)
        ->and($model->orderItem->id)->toBe($item)
        ->and($model->status)->toBe(EntitlementStatus::Active)
        ->and($model->granted_at)->not->toBeNull();
});

it('does not leak another buyer entitlement through user relationships', function () {
    $owner = $this->makeUser('owner@test.local');
    $other = $this->makeUser('other@test.local');
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $this->makeEntitlement($owner, $book);

    expect(User::findOrFail($owner)->entitlements()->count())->toBe(1)
        ->and(User::findOrFail($other)->entitlements()->count())->toBe(0);
});

it('filters active entitlements only', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $activeBook = $this->makeBook($publisher, 'buku-active');
    $revokedBook = $this->makeBook($publisher, 'buku-revoked');
    $this->makeEntitlement($buyer, $activeBook);
    $revoked = $this->makeEntitlement($buyer, $revokedBook, null, 'revoked');
    DB::table('book_entitlements')->where('id', $revoked)->update(['revoked_at' => now()]);

    expect(BookEntitlement::active()->pluck('book_id')->all())->toBe([$activeBook])
        ->and(BookEntitlement::findOrFail($revoked)->status)->toBe(EntitlementStatus::Revoked);
});

it('stores reading position as a string and keeps progress as integer', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('reading_progress')->insert([
        'user_id' => $buyer,
        'book_id' => $book,
        'position' => 'bab-3-hal-41',
        'progress_percent' => 23,
        'last_read_at' => now(),
    ]);

    $model = ReadingProgress::where('user_id', $buyer)->firstOrFail();

    expect($model->position)->toBe('bab-3-hal-41')
        ->and($model->progress_percent)->toBeInt()->toBe(23)
        ->and($model->user->id)->toBe($buyer)
        ->and($model->book->id)->toBe($book)
        ->and($model->getTable())->toBe('reading_progress');
});

it('links bookmarks to buyer and book', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('bookmarks')->insert([
        'user_id' => $buyer,
        'book_id' => $book,
        'position' => '41',
        'label' => 'Awal bab 3',
    ]);

    $model = Bookmark::firstOrFail();

    expect($model->user->id)->toBe($buyer)
        ->and($model->book->id)->toBe($book)
        ->and($model->position)->toBe('41')
        ->and($model->label)->toBe('Awal bab 3');
});
