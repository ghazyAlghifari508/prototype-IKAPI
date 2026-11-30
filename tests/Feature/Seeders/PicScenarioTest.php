<?php

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Order;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\Development\Support\DevelopmentData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

beforeEach(function () {
    $this->freezeDevelopmentClock();
    $this->seedDevelopmentData();
});

afterEach(function () {
    $this->releaseDevelopmentClock();
});

function developmentUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('stores every development password as a Laravel hash', function () {
    foreach (User::query()->get() as $user) {
        expect($user->password)->not->toBe($this->developmentPassword())
            ->and(Hash::check($this->developmentPassword(), $user->password))->toBeTrue();
    }
});

it('authenticates the seeded buyer with the real login endpoint', function () {
    $response = $this->post(route('login.store'), [
        'email' => DevelopmentData::BUYER_A_EMAIL,
        'password' => $this->developmentPassword(),
    ]);

    $response->assertRedirect(route('library'));
    $this->assertAuthenticatedAs(developmentUser(DevelopmentData::BUYER_A_EMAIL));
});

it('authenticates the seeded administrator through the admin portal', function () {
    $response = $this->post(route('login.store'), [
        'email' => DevelopmentData::ADMIN_EMAIL,
        'password' => $this->developmentPassword(),
        'portal' => 'admin',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs(developmentUser(DevelopmentData::ADMIN_EMAIL));
});

it('redirects an approved publisher to the publisher portal after login', function () {
    $response = $this->post(route('login.store'), [
        'email' => DevelopmentData::PUBLISHER_A_EMAIL,
        'password' => $this->developmentPassword(),
    ]);

    $response->assertRedirect(route('publisher.dashboard'));
    $this->assertAuthenticatedAs(developmentUser(DevelopmentData::PUBLISHER_A_EMAIL));
});

it('redirects a pending publisher to the status page after login', function () {
    $response = $this->post(route('login.store'), [
        'email' => DevelopmentData::PUBLISHER_PENDING_EMAIL,
        'password' => $this->developmentPassword(),
    ]);

    $response->assertRedirect(route('publisher.status'));
});

it('rejects inactive and suspended development accounts at login', function (string $email) {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $email,
        'password' => $this->developmentPassword(),
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
})->with([
    DevelopmentData::BUYER_INACTIVE_EMAIL,
    DevelopmentData::BUYER_SUSPENDED_EMAIL,
]);

it('enforces order ownership between buyers', function () {
    $buyerA = developmentUser(DevelopmentData::BUYER_A_EMAIL);
    $buyerB = developmentUser(DevelopmentData::BUYER_B_EMAIL);

    $ownOrder = Order::query()->where('reference', DevelopmentData::ORDER_AWAITING)->firstOrFail();
    $otherOrder = Order::query()->where('reference', DevelopmentData::ORDER_OTHER_BUYER)->firstOrFail();

    expect(Gate::forUser($buyerA)->allows('view', $ownOrder))->toBeTrue()
        ->and(Gate::forUser($buyerA)->allows('view', $otherOrder))->toBeFalse()
        ->and(Gate::forUser($buyerB)->allows('view', $otherOrder))->toBeTrue()
        ->and(Gate::forUser($buyerB)->allows('view', $ownOrder))->toBeFalse();
});

it('isolates publisher book management', function () {
    $publisherA = developmentUser(DevelopmentData::PUBLISHER_A_EMAIL);
    $publisherB = developmentUser(DevelopmentData::PUBLISHER_B_EMAIL);

    $ownBook = Book::query()->where('slug', DevelopmentData::BOOK_LASKAR)->firstOrFail();
    $otherBook = Book::query()->where('slug', DevelopmentData::BOOK_PENDIDIKAN_KARAKTER)->firstOrFail();

    expect(Gate::forUser($publisherA)->allows('update', $ownBook))->toBeTrue()
        ->and(Gate::forUser($publisherA)->allows('update', $otherBook))->toBeFalse()
        ->and(Gate::forUser($publisherB)->allows('update', $otherBook))->toBeTrue();
});

it('requires approval before restricted publisher capabilities', function () {
    $approved = developmentUser(DevelopmentData::PUBLISHER_A_EMAIL);
    $pending = developmentUser(DevelopmentData::PUBLISHER_PENDING_EMAIL);

    expect(Gate::forUser($approved)->allows('create', Book::class))->toBeTrue()
        ->and(Gate::forUser($pending)->allows('create', Book::class))->toBeFalse();

    $this->actingAs($pending)
        ->get(route('publisher.dashboard'))
        ->assertRedirect(route('publisher.status'));

    $this->actingAs($approved)
        ->get(route('publisher.dashboard'))
        ->assertOk();
});

it('grants reading access only with an active entitlement', function () {
    $buyerA = developmentUser(DevelopmentData::BUYER_A_EMAIL);
    $buyerEmpty = developmentUser(DevelopmentData::BUYER_EMPTY_EMAIL);

    $ownedBook = Book::query()->where('slug', DevelopmentData::BOOK_LASKAR)->firstOrFail();
    $notOwnedBook = Book::query()->where('slug', DevelopmentData::BOOK_BUMI_PARAHYANGAN)->firstOrFail();

    expect(Gate::forUser($buyerA)->allows('readBook', $ownedBook))->toBeTrue()
        ->and(Gate::forUser($buyerA)->allows('readBook', $notOwnedBook))->toBeFalse()
        ->and(Gate::forUser($buyerEmpty)->allows('readBook', $ownedBook))->toBeFalse();

    // The reader route is still a fixture-rendered prototype page (B9/Devina/Falih own the migration);
    // B8 proves the authorization contract through the shared `readBook` gate.
});

it('isolates publisher earnings and withdrawals', function () {
    $publisherA = developmentUser(DevelopmentData::PUBLISHER_A_EMAIL);
    $publisherB = developmentUser(DevelopmentData::PUBLISHER_B_EMAIL);

    $earningA = PublisherEarning::query()
        ->whereHas('publisherProfile', fn ($q) => $q->where('slug', DevelopmentData::PUBLISHER_A_SLUG))
        ->firstOrFail();
    $earningB = PublisherEarning::query()
        ->whereHas('publisherProfile', fn ($q) => $q->where('slug', DevelopmentData::PUBLISHER_B_SLUG))
        ->firstOrFail();
    $withdrawalA = Withdrawal::query()
        ->whereHas('publisherProfile', fn ($q) => $q->where('slug', DevelopmentData::PUBLISHER_A_SLUG))
        ->firstOrFail();

    expect(Gate::forUser($publisherA)->allows('view', $earningA))->toBeTrue()
        ->and(Gate::forUser($publisherA)->allows('view', $earningB))->toBeFalse()
        ->and(Gate::forUser($publisherA)->allows('view', $withdrawalA))->toBeTrue()
        ->and(Gate::forUser($publisherB)->allows('view', $withdrawalA))->toBeFalse();
});

it('keeps moderation an administrator capability', function () {
    $admin = developmentUser(DevelopmentData::ADMIN_EMAIL);
    $buyer = developmentUser(DevelopmentData::BUYER_A_EMAIL);
    $review = Review::query()->firstOrFail();

    expect(Gate::forUser($admin)->allows('moderate', $review))->toBeTrue()
        ->and(Gate::forUser($buyer)->allows('moderate', $review))->toBeFalse();

    $order = Order::query()->where('reference', DevelopmentData::ORDER_OTHER_BUYER)->firstOrFail();
    expect(Gate::forUser($admin)->allows('view', $order))->toBeTrue();
});

it('provides every role the data its portal needs', function () {
    expect(User::query()->where('role', UserRole::Publisher)->count())->toBe(6)
        ->and(PublisherProfile::query()->where('status', 'approved')->count())->toBe(4)
        ->and(Book::query()->where('status', BookStatus::Published)->count())->toBe(12)
        ->and(Order::query()->where('status', OrderStatus::Paid)->count())->toBe(5)
        ->and(Review::query()->where('status', ReviewStatus::Hidden)->count())->toBe(1);
});
