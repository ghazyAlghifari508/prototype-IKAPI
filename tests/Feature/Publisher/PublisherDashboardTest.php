<?php

use App\Enums\EarningStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: PublisherProfile}
 */
function publisherDashboardFixture(): array
{
    $user = User::factory()->publisher()->create(['email' => 'dashboard.penerbit@example.test']);
    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Dashboard Uji',
        'slug' => 'penerbit-dashboard-uji',
    ]);

    return [$user, $profile];
}

/**
 * Create one paid order with a single item of the given publisher.
 *
 * @return array{order: Order, item: OrderItem}
 */
function publisherDashboardPaidOrder(PublisherProfile $profile, Book $book, string $reference, int $quantity, int $subtotal, ?int $fee = null, ?CarbonImmutable $paidAt = null): array
{
    $order = Order::factory()->paid()->create([
        'reference' => $reference,
        'paid_at' => $paidAt === null ? now() : $paidAt->utc(),
    ]);

    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => $quantity,
        'subtotal' => $subtotal,
        'platform_fee_amount' => $fee,
    ]);

    return ['order' => $order, 'item' => $item];
}

it('computes the dashboard payload from the publisher paid orders, earnings and reviews', function () {
    [$user, $profile] = publisherDashboardFixture();

    $published = Book::factory()->published()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Terbit Uji',
        'slug' => 'buku-terbit-uji',
        'author_name' => 'Penulis Satu',
        'price' => 30000,
    ]);
    Book::factory()->draft()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Draf Uji',
        'slug' => 'buku-draf-uji',
    ]);

    $threeDaysAgo = CarbonImmutable::now('Asia/Jakarta')->subDays(3)->setTime(12, 0);

    $a = publisherDashboardPaidOrder($profile, $published, 'IKP-DASH-A', 3, 90000, 5000);
    $b = publisherDashboardPaidOrder($profile, $published, 'IKP-DASH-B', 1, 20000, 0);
    $e = publisherDashboardPaidOrder($profile, $published, 'IKP-DASH-E', 1, 5000);
    $f = publisherDashboardPaidOrder($profile, $published, 'IKP-DASH-F', 4, 40000, null, $threeDaysAgo);

    // Unpaid order: never counted as sold revenue.
    $awaiting = Order::factory()->awaitingPayment()->create(['reference' => 'IKP-DASH-C']);
    OrderItem::factory()->create([
        'order_id' => $awaiting->id,
        'book_id' => $published->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 2,
        'subtotal' => 60000,
    ]);

    // Another publisher's paid order must not leak into this dashboard.
    $other = PublisherProfile::factory()->approved()->create(['publisher_name' => 'Penerbit Lain', 'slug' => 'penerbit-lain-uji']);
    $otherBook = Book::factory()->published()->create(['publisher_profile_id' => $other->id]);
    $otherPaid = publisherDashboardPaidOrder($other, $otherBook, 'IKP-DASH-D', 7, 105000);

    PublisherEarning::factory()->create([
        'order_item_id' => $a['item']->id,
        'publisher_profile_id' => $profile->id,
        'gross_amount' => 90000,
        'platform_fee_amount' => 5000,
        'net_amount' => 85000,
        'status' => EarningStatus::Available,
        'available_at' => now(),
    ]);
    PublisherEarning::factory()->create([
        'order_item_id' => $b['item']->id,
        'publisher_profile_id' => $profile->id,
        'gross_amount' => 20000,
        'platform_fee_amount' => 0,
        'net_amount' => 20000,
        'status' => EarningStatus::Pending,
    ]);
    PublisherEarning::factory()->create([
        'order_item_id' => $e['item']->id,
        'publisher_profile_id' => $profile->id,
        'gross_amount' => 5000,
        'platform_fee_amount' => 0,
        'net_amount' => 5000,
        'status' => EarningStatus::Reversed,
    ]);
    PublisherEarning::factory()->create([
        'order_item_id' => $otherPaid['item']->id,
        'publisher_profile_id' => $other->id,
        'gross_amount' => 105000,
        'platform_fee_amount' => 0,
        'net_amount' => 105000,
        'status' => EarningStatus::Available,
        'available_at' => now(),
    ]);

    $review = Review::factory()->create(['book_id' => $published->id, 'rating' => 5]);
    ReviewReply::factory()->create(['review_id' => $review->id, 'publisher_profile_id' => $profile->id]);
    Review::factory()->hidden()->create(['book_id' => $published->id]);
    Review::factory()->create(['book_id' => $otherBook->id]);

    $response = $this->actingAs($user)->get(route('publisher.dashboard'))->assertOk();
    $portal = $response->viewData('portal');

    expect($portal['books'])->toBe(1)
        ->and($portal['booksTotal'])->toBe(2)
        ->and($portal['booksSub'])->toBe('1 judul terbit dari 2 judul di katalog')
        ->and($portal['sold'])->toBe(9)
        ->and($portal['soldSub'])->toBe('9 eksemplar terjual pada katalog')
        ->and($portal['revenue'])->toBe(105000)
        ->and($portal['revenueSub'])->toBe('Akumulasi neto setelah bagi hasil platform')
        ->and($portal['balance'])->toBe(85000)
        ->and($portal['balanceSub'])->toBe('Dapat diajukan untuk pencairan')
        ->and($portal['daily'])->toHaveCount(30)
        ->and(array_sum($portal['daily']))->toBe(9)
        ->and($portal['daily'][26])->toBe(4)
        ->and($portal['daily'][29])->toBe(5)
        ->and($portal['dailyLabels'])->toHaveCount(30)
        ->and($portal['dailyLabels'][29])->toBe(CarbonImmutable::now('Asia/Jakarta')->locale('id')->translatedFormat('j M'))
        ->and($portal['updated'])->toEndWith('WIB')
        ->and($portal['reviews'])->toBe(['total' => 1, 'replied' => 1, 'unreplied' => 0, 'responseRate' => 100]);

    $references = array_column($portal['recentOrders'], 'reference');

    expect($references)->toHaveCount(4)
        ->and($references)->toContain('IKP-DASH-A', 'IKP-DASH-B', 'IKP-DASH-E', 'IKP-DASH-F')
        ->and($references)->not->toContain('IKP-DASH-C', 'IKP-DASH-D');

    $rowA = collect($portal['recentOrders'])->firstWhere('reference', 'IKP-DASH-A');

    expect($rowA['net'])->toBe(85000)
        ->and($rowA['title'])->toBe('Buku Terbit Uji')
        ->and($rowA['author'])->toBe('Penulis Satu')
        ->and($rowA['status'])->toBe('paid')
        ->and($rowA['statusLabel'])->toBe('Lunas')
        ->and($rowA['dateText'])->toEndWith('WIB');
});

it('renders the dashboard empty state for an approved publisher without data', function () {
    [$user] = publisherDashboardFixture();

    $response = $this->actingAs($user)->get(route('publisher.dashboard'))->assertOk();
    $portal = $response->viewData('portal');

    expect($portal['books'])->toBe(0)
        ->and($portal['booksTotal'])->toBe(0)
        ->and($portal['booksSub'])->toBe('0 judul terbit dari 0 judul di katalog')
        ->and($portal['sold'])->toBe(0)
        ->and($portal['revenue'])->toBe(0)
        ->and($portal['balance'])->toBe(0)
        ->and(array_sum($portal['daily']))->toBe(0)
        ->and(array_filter($portal['daily']))->toBe([])
        ->and($portal['recentOrders'])->toBe([])
        ->and($portal['reviews']['total'])->toBe(0);

    $response->assertSee('"books":0', false)
        ->assertSee('"recentOrders":[]', false);
});

it('forbids buyers and redirects guests away from the publisher dashboard', function () {
    $this->get(route('publisher.dashboard'))->assertRedirect(route('login'));

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('publisher.dashboard'))->assertForbidden();
});
