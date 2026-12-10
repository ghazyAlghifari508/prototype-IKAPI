<?php

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: PublisherProfile, 2: Book}
 */
function publisherInvoiceFixture(): array
{
    $user = User::factory()->publisher()->create();
    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'PT Kiblat Buku Utama',
        'slug' => 'pt-kiblat-invoice-'.$user->id,
        'ikapi_member_number' => '041/JBA/2020',
        'address' => 'Jl. Lengkong Besar No. 127, Bandung 40261',
    ]);
    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Laskar Aksara Pasundan',
        'slug' => 'laskar-aksara-pasundan-'.$user->id,
        'author_name' => 'Ayi R. Kurnia',
        'price' => 45000,
    ]);

    return [$user, $profile, $book];
}

it('renders an order invoice with only this publisher items and share', function () {
    [$user, $profile, $book] = publisherInvoiceFixture();

    $buyer = User::factory()->buyer()->create(['name' => 'Pembeli Uji']);

    $other = PublisherProfile::factory()->approved()->create();
    $otherBook = Book::factory()->published()->create(['publisher_profile_id' => $other->id]);

    $order = Order::factory()->paid()->create([
        'reference' => 'IKP-20261201-001',
        'buyer_user_id' => $buyer->id,
        'subtotal' => 135000,
        'total' => 135000,
    ]);

    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 2,
        'unit_price' => 45000,
        'subtotal' => 90000,
        'platform_fee_amount' => 9000,
        'publisher_earning_amount' => 81000,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $otherBook->id,
        'publisher_profile_id' => $other->id,
        'quantity' => 1,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    PublisherEarning::factory()->create([
        'publisher_profile_id' => $profile->id,
        'order_item_id' => $item->id,
        'gross_amount' => 90000,
        'platform_fee_amount' => 9000,
        'net_amount' => 81000,
    ]);

    $this->actingAs($user)
        ->get(route('publisher.invoice', ['order' => 'IKP-20261201-001']))
        ->assertOk()
        ->assertViewIs('publisher.invoice')
        ->assertViewHas('orderId', 'IKP-20261201-001')
        ->assertSee('window.IKAPI_P8_DATA', false)
        ->assertViewHas('portal', function (array $portal) use ($order, $user): bool {
            $invoice = $portal['invoice'];

            return $invoice['order'] === $order->reference
                && $invoice['reference'] === $order->reference
                && $invoice['status'] === 'Lunas'
                && $invoice['buyer'] === 'Pembeli Uji'
                && $invoice['currency'] === 'IDR'
                && $invoice['paidAt'] !== null
                && $invoice['date'] === $order->paid_at?->copy()->timezone('Asia/Jakarta')->format('Y-m-d')
                && $invoice['gross'] === 90000
                && $invoice['fee'] === 9000
                && $invoice['net'] === 81000
                && $invoice['publisher'] === [
                    'name' => 'PT Kiblat Buku Utama',
                    'memberNo' => '041/JBA/2020',
                    'address' => 'Jl. Lengkong Besar No. 127, Bandung 40261',
                    'email' => $user->email,
                ]
                && $invoice['items'] === [[
                    'title' => 'Laskar Aksara Pasundan',
                    'author' => 'Ayi R. Kurnia',
                    'qty' => 2,
                    'unitPrice' => 45000,
                    'subtotal' => 90000,
                ]];
        });
});

it('shows the most recent owned order when no order is given', function () {
    [$user, $profile, $book] = publisherInvoiceFixture();

    foreach ([
        ['reference' => 'IKP-20261101-001', 'created_at' => now()->subDay()],
        ['reference' => 'IKP-20261201-009', 'created_at' => now()],
    ] as $attributes) {
        $order = Order::factory()->paid()->create($attributes + ['subtotal' => 45000, 'total' => 45000]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'publisher_profile_id' => $profile->id,
            'subtotal' => 45000,
        ]);
    }

    $this->actingAs($user)
        ->get(route('publisher.invoice'))
        ->assertOk()
        ->assertViewIs('publisher.invoice')
        ->assertViewHas('orderId', 'IKP-20261201-009');
});

it('resolves an order by numeric id and answers 404 for unknown or foreign orders', function () {
    [$user, $profile, $book] = publisherInvoiceFixture();

    $order = Order::factory()->paid()->create([
        'reference' => 'IKP-20261201-002',
        'subtotal' => 45000,
        'total' => 45000,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $profile->id,
        'subtotal' => 45000,
    ]);

    $this->actingAs($user)
        ->get(route('publisher.invoice', ['order' => (string) $order->id]))
        ->assertOk()
        ->assertViewHas('orderId', 'IKP-20261201-002');

    $this->actingAs($user)
        ->get(route('publisher.invoice', ['order' => 'IKP-TIDAK-ADA']))
        ->assertNotFound();

    $other = PublisherProfile::factory()->approved()->create();
    $otherBook = Book::factory()->published()->create(['publisher_profile_id' => $other->id]);

    $foreign = Order::factory()->paid()->create([
        'reference' => 'IKP-20261201-003',
        'subtotal' => 45000,
        'total' => 45000,
    ]);

    OrderItem::factory()->create([
        'order_id' => $foreign->id,
        'book_id' => $otherBook->id,
        'publisher_profile_id' => $other->id,
        'subtotal' => 45000,
    ]);

    $this->actingAs($user)
        ->get(route('publisher.invoice', ['order' => 'IKP-20261201-003']))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('publisher.invoice', ['order' => (string) $foreign->id]))
        ->assertNotFound();
});

it('keeps an explicit empty state for a publisher without any sold order', function () {
    [$user] = publisherInvoiceFixture();

    $this->actingAs($user)
        ->get(route('publisher.invoice'))
        ->assertOk()
        ->assertViewIs('publisher.invoice')
        ->assertViewHas('orderId', null)
        ->assertViewHas('portal', fn (array $portal): bool => $portal['invoice'] === null)
        ->assertSee('"invoice":null', false)
        ->assertSee('window.IKAPI_P8_DATA', false);
});

it('forbids guests and buyers from opening the publisher invoice', function () {
    $this->get(route('publisher.invoice'))->assertRedirect(route('login'));

    [$user] = publisherInvoiceFixture();
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('publisher.invoice'))->assertForbidden();
    $this->actingAs($user)->get(route('publisher.invoice'))->assertOk();
});
