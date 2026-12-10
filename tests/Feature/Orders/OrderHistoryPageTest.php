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
    $this->publisher = PublisherProfile::factory()->create();
    $this->book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Laskar Aksara Pasundan',
        'slug' => 'laskar-aksara-pasundan',
        'author_name' => 'Ayi R. Kurnia',
        'price' => 45000,
    ]);
});

it('renders persisted orders and status counts for the authenticated buyer', function () {
    $paid = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher)['order'];

    $pending = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    OrderItem::factory()->create([
        'order_id' => $pending->id,
        'book_id' => $this->book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $this->book->title,
        'book_slug' => $this->book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);
    Payment::factory()->pending()->create(['order_id' => $pending->id, 'amount' => 45000]);

    $failed = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    Payment::factory()->failed()->create(['order_id' => $failed->id, 'amount' => 45000]);

    $expired = Order::factory()->expired()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertViewIs('buyer.orders.index')
        ->assertSee('Semua (4)')
        ->assertSee('Berhasil (1)')
        ->assertSee('Menunggu (1)')
        ->assertSee('Gagal (1)')
        ->assertSee('Kedaluwarsa (1)')
        ->assertSee($paid->reference)
        ->assertSee('Lihat Rincian')
        ->assertSee('Beri Ulasan')
        ->assertDontSee('modal-order-detail');
});

it('filters the history by canonical status', function () {
    $paid = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher)['order'];

    $pending = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    Payment::factory()->pending()->create(['order_id' => $pending->id, 'amount' => 45000]);

    $this->actingAs($this->buyer)
        ->get(route('orders', ['status' => 'success']))
        ->assertOk()
        ->assertSee($paid->reference)
        ->assertDontSee($pending->reference);

    $this->actingAs($this->buyer)
        ->get(route('orders', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($pending->reference)
        ->assertDontSee($paid->reference);
});

it('shows review progress and changes the action after every book is reviewed', function () {
    ['order' => $order, 'item' => $item] = $this->finalizedPurchase($this->buyer, $this->book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Belum diulas')
        ->assertSee('Beri Ulasan');

    $this->actingAs($this->buyer)->postJson(route('reviews.store', $order->id), [
        'order_item_id' => $item->id,
        'rating' => 5,
        'comment' => 'Selesai diulas.',
    ])->assertOk();

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Sudah diulas')
        ->assertSee('Lihat Ulasan')
        ->assertDontSee('Beri Ulasan');
});

it('offers continue-payment for a pending order with an active attempt', function () {
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $this->book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $this->book->title,
        'book_slug' => $this->book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    $payment = Payment::factory()->pending()->create(['order_id' => $order->id, 'amount' => 45000]);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Lanjutkan Pembayaran')
        ->assertSee(route('cart').'?payment='.$payment->id, false);
});

it('offers method selection for a pending order without any payment attempt', function () {
    $order = Order::factory()->awaitingPayment()->withTotals(45000)->create(['buyer_user_id' => $this->buyer->id]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $this->book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => $this->book->title,
        'book_slug' => $this->book->slug,
        'unit_price' => 45000,
        'subtotal' => 45000,
    ]);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Lanjutkan Pembayaran')
        ->assertSee(route('cart').'?order='.$order->id, false);
});

it('never lists another buyer orders', function () {
    $other = User::factory()->buyer()->create();
    ['order' => $foreign] = $this->finalizedPurchase($other, $this->book, $this->publisher);

    $this->actingAs($this->buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Belum Ada Pesanan')
        ->assertDontSee($foreign->reference);
});
