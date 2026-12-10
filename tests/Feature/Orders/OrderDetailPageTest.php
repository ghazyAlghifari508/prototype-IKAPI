<?php

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reviews\Concerns\CreatesPurchases;

uses(RefreshDatabase::class, CreatesPurchases::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->otherBuyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();
    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Laskar Aksara Pasundan',
        'slug' => 'laskar-aksara-pasundan',
        'author_name' => 'Ayi R. Kurnia',
        'price' => 45000,
    ]);
});

it('shows the dedicated order detail page to its buyer', function () {
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('orders.show', $order->id))
        ->assertOk()
        ->assertViewIs('buyer.orders.show')
        ->assertSee($order->reference)
        ->assertSee($item->book_title)
        ->assertSee('Rincian Pesanan')
        ->assertSee('Ulasan Pembelian');
});

it('denies another buyer and guests', function () {
    ['order' => $order] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->actingAs($this->otherBuyer)
        ->get(route('orders.show', $order->id))
        ->assertNotFound();

    auth()->logout();
    $this->get(route('orders.show', $order->id))->assertRedirect(route('login'));
});

it('keeps historical order prices after the catalog price changes', function () {
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->book->update(['price' => 99000, 'title' => 'Judul Baru']);

    $this->actingAs($this->buyer)
        ->get(route('orders.show', $order->id))
        ->assertOk()
        ->assertSee($item->book_title)
        ->assertSee('Rp 45.000')
        ->assertDontSee('Rp 99.000');
});

it('still returns the buyer-owned JSON contract for API clients', function () {
    ['order' => $order] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->actingAs($this->buyer)
        ->getJson(route('orders.show', $order->id))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.order_id', $order->id)
        ->assertJsonCount(1, 'data.items');
});

it('lists every purchased book on a multi-book order', function () {
    $secondBook = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Antologi Puisi Pasundan Kiwari',
        'slug' => 'antologi-puisi-pasundan-kiwari',
        'author_name' => 'Dadan Sutisna',
        'price' => 38000,
    ]);

    ['order' => $order] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $second = OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $secondBook->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $secondBook->title,
        'book_slug' => $secondBook->slug,
        'unit_price' => 38000,
        'subtotal' => 38000,
    ]);

    $order->forceFill(['subtotal' => 83000, 'total' => 83000])->save();
    Payment::query()->where('order_id', $order->id)->update(['amount' => 83000]);

    $this->actingAs($this->buyer)
        ->get(route('orders.show', $order->id))
        ->assertOk()
        ->assertSee('Laskar Aksara Pasundan')
        ->assertSee('Antologi Puisi Pasundan Kiwari')
        ->assertSee('0 dari 2 buku telah diulas');
});

it('does not show review actions on a non-successful order', function () {
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create([
        'buyer_user_id' => $this->buyer->id,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $this->book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $this->book->title,
        'book_slug' => $this->book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    Payment::factory()->pending()->create(['order_id' => $order->id, 'amount' => 45000]);

    $this->actingAs($this->buyer)
        ->get(route('orders.show', $order->id))
        ->assertOk()
        ->assertSee('Batas Pembayaran')
        ->assertSee('Lanjutkan Pembayaran')
        ->assertDontSee('Ulasan Pembelian')
        ->assertDontSee('Kirim Ulasan');
});
