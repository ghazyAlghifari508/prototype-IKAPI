<?php

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: PublisherProfile, 2: Book}
 */
function publisherOrdersFixture(): array
{
    $user = User::factory()->publisher()->create(['email' => 'pesanan.penerbit@example.test']);
    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Pesanan Uji',
        'slug' => 'penerbit-pesanan-uji',
    ]);
    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Pesanan Uji',
        'slug' => 'buku-pesanan-uji',
        'author_name' => 'Penulis Pesanan',
        'cover_path' => 'covers/B07.jpg',
    ]);

    return [$user, $profile, $book];
}

it('lists only the publisher orders with their own items and shares', function () {
    [$user, $profile, $book] = publisherOrdersFixture();

    $buyer = User::factory()->buyer()->create(['name' => 'Pembeli Uji Satu']);

    // A paid order mixing this publisher's line with another publisher's line.
    $other = PublisherProfile::factory()->approved()->create(['publisher_name' => 'Penerbit Pesanan Lain', 'slug' => 'penerbit-pesanan-lain']);
    $otherBook = Book::factory()->published()->create(['publisher_profile_id' => $other->id]);

    $mixed = Order::factory()->paid()->create([
        'reference' => 'IKP-ORD-A',
        'buyer_user_id' => $buyer->id,
        'subtotal' => 90000,
        'total' => 90000,
    ]);

    OrderItem::factory()->create([
        'order_id' => $mixed->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 2,
        'subtotal' => 60000,
        'platform_fee_amount' => 6000,
    ]);
    OrderItem::factory()->create([
        'order_id' => $mixed->id,
        'book_id' => $otherBook->id,
        'publisher_profile_id' => $other->id,
        'quantity' => 1,
        'subtotal' => 30000,
    ]);

    // An unpaid order of this publisher is still listed, with its own status label.
    $awaiting = Order::factory()->awaitingPayment()->create([
        'reference' => 'IKP-ORD-B',
        'buyer_user_id' => $buyer->id,
    ]);
    OrderItem::factory()->create([
        'order_id' => $awaiting->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 1,
        'subtotal' => 20000,
    ]);

    // An order that only contains another publisher's items is invisible here.
    $foreign = Order::factory()->paid()->create(['reference' => 'IKP-ORD-C']);
    OrderItem::factory()->create([
        'order_id' => $foreign->id,
        'book_id' => $otherBook->id,
        'publisher_profile_id' => $other->id,
        'quantity' => 5,
        'subtotal' => 150000,
    ]);

    $response = $this->actingAs($user)->get(route('publisher.orders'))->assertOk();
    $portal = $response->viewData('portal');
    $rows = collect($portal['orders'])->keyBy('reference');

    expect($rows)->toHaveCount(2)
        ->and($rows->keys()->all())->not->toContain('IKP-ORD-C')
        ->and($portal['today'])->toBe(CarbonImmutable::now('Asia/Jakarta')->toDateString())
        ->and($portal['capped'])->toBeFalse();

    $rowA = $rows['IKP-ORD-A'];

    expect($rowA['id'])->toBe('IKP-ORD-A')
        ->and($rowA['buyer'])->toBe('Pembeli Uji Satu')
        ->and($rowA['status'])->toBe('paid')
        ->and($rowA['statusLabel'])->toBe('Lunas')
        ->and($rowA['qty'])->toBe(2)
        ->and($rowA['net'])->toBe(54000)
        ->and($rowA['total'])->toBe(90000)
        ->and($rowA['book'])->toBe('Buku Pesanan Uji')
        ->and($rowA['author'])->toBe('Penulis Pesanan')
        ->and($rowA['cover'])->toBe(asset('assets/ikapi/covers/B07.jpg'))
        ->and($rowA['date'])->toBe(CarbonImmutable::now('Asia/Jakarta')->toDateString())
        ->and($rowA['dateText'])->toEndWith('WIB')
        ->and($rowA['invoice'])->toBe(route('publisher.invoice', ['order' => 'IKP-ORD-A']))
        ->and($rowA['items'])->toBe([[
            'title' => 'Buku Pesanan Uji',
            'author' => 'Penulis Pesanan',
            'qty' => 2,
            'net' => 54000,
        ]]);

    $rowB = $rows['IKP-ORD-B'];

    expect($rowB['status'])->toBe('awaiting_payment')
        ->and($rowB['statusLabel'])->toBe('Menunggu Pembayaran')
        ->and($rowB['qty'])->toBe(1)
        ->and($rowB['net'])->toBe(20000)
        ->and($rowB['items'])->toHaveCount(1);
});

it('prefers the stored publisher earning snapshot when the fee policy filled it', function () {
    [$user, $profile, $book] = publisherOrdersFixture();

    $order = Order::factory()->paid()->create(['reference' => 'IKP-ORD-SNAP', 'total' => 50000]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 1,
        'subtotal' => 50000,
        'platform_fee_amount' => 5000,
        'publisher_earning_amount' => 47000,
    ]);

    $portal = $this->actingAs($user)->get(route('publisher.orders'))->assertOk()->viewData('portal');

    expect($portal['orders'])->toHaveCount(1)
        ->and($portal['orders'][0]['net'])->toBe(47000);
});

it('renders the orders empty state for an approved publisher without orders', function () {
    [$user] = publisherOrdersFixture();

    $response = $this->actingAs($user)->get(route('publisher.orders'))->assertOk();
    $portal = $response->viewData('portal');

    expect($portal['orders'])->toBe([])
        ->and($portal['capped'])->toBeFalse();

    $response->assertSee('"orders":[]', false);
});

it('forbids buyers and redirects guests away from the publisher orders page', function () {
    $this->get(route('publisher.orders'))->assertRedirect(route('login'));

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('publisher.orders'))->assertForbidden();
});
