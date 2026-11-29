<?php

use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\ReadingProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Authorization\Concerns\CreatesAuthorizationFixtures;

uses(RefreshDatabase::class, CreatesAuthorizationFixtures::class);

beforeEach(function () {
    $this->buyer = $this->activeUser('entitlement-buyer@test.local');
    $this->other = $this->activeUser('entitlement-other@test.local');
    [$this->publisherUser, $this->publisher] = $this->publisherUser('entitlement-pub@test.local', 'approved', 'entitlement-pub');
    $this->book = Book::findOrFail($this->makeBook($this->publisher->id, 'entitlement-book'));
});

it('grants the read capability from an active entitlement', function () {
    $this->makeEntitlement($this->buyer->id, $this->book->id);

    expect(Gate::forUser($this->buyer)->allows('readBook', $this->book))->toBeTrue()
        ->and(Gate::forUser($this->other)->allows('readBook', $this->book))->toBeFalse();
});

it('denies reading without an entitlement or with a revoked one', function () {
    expect(Gate::forUser($this->buyer)->allows('readBook', $this->book))->toBeFalse();

    $entitlement = BookEntitlement::findOrFail($this->makeEntitlement($this->buyer->id, $this->book->id));
    DB::table('book_entitlements')->where('id', $entitlement->id)->update([
        'status' => 'revoked',
        'revoked_at' => now(),
    ]);

    expect(Gate::forUser($this->buyer)->allows('readBook', $this->book))->toBeFalse();
});

it('does not treat a pending order or cart as purchase evidence', function () {
    $order = $this->makeOrder($this->buyer->id, 'IKP-ENTITLEMENT-001');
    $this->makeOrderItem($order, $this->book->id, $this->publisher->id);
    $this->makeCart($this->buyer->id);

    expect(Gate::forUser($this->buyer)->allows('readBook', $this->book))->toBeFalse()
        ->and(Gate::forUser($this->buyer)->allows('review', $this->book))->toBeFalse();
});

it('scopes entitlements and reading records per buyer', function () {
    $this->makeEntitlement($this->buyer->id, $this->book->id);
    $this->makeReadingProgress($this->buyer->id, $this->book->id);
    $this->makeBookmark($this->buyer->id, $this->book->id);

    expect(Gate::forUser($this->buyer)->allows('viewAny', BookEntitlement::class))->toBeTrue()
        ->and(BookEntitlement::query()->where('user_id', $this->other->id)->count())->toBe(0)
        ->and(ReadingProgress::query()->where('user_id', $this->other->id)->count())->toBe(0)
        ->and(Bookmark::query()->where('user_id', $this->other->id)->count())->toBe(0);
});
