<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('links order to buyer, items and payment attempts', function () {
    $buyer = $this->makeUser('commerce@test.local');
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer, 'IKP-20261129-201');
    $item = $this->makeOrderItem($order, $book, $publisher);
    $first = $this->makePayment($order, 'MID-COMMERCE-001');
    $second = $this->makePayment($order, 'MID-COMMERCE-002');

    $model = Order::with(['buyer', 'items', 'payments'])->findOrFail($order);

    expect($model->buyer->id)->toBe($buyer)
        ->and($model->items->pluck('id')->all())->toBe([$item])
        ->and($model->items->first()->book->id)->toBe($book)
        ->and($model->items->first()->publisherProfile->id)->toBe($publisher)
        ->and($model->payments->pluck('id')->sort()->values()->all())->toBe([$first, $second])
        ->and(Payment::findOrFail($first)->order->id)->toBe($order);
});

it('casts order and payment status to their own enums', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);
    $payment = $this->makePayment($order);

    expect(Order::findOrFail($order)->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(Payment::findOrFail($payment)->status)->toBe(PaymentStatus::Pending)
        ->and(Payment::findOrFail($payment)->isPending())->toBeTrue()
        ->and(Payment::findOrFail($payment)->isPaid())->toBeFalse();
});

it('keeps the raw gateway status separate from the internal status', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);
    $payment = $this->makePayment($order);
    DB::table('payments')->where('id', $payment)->update([
        'status' => 'paid',
        'gateway_status' => 'settlement',
        'paid_at' => now(),
    ]);

    $model = Payment::findOrFail($payment);

    expect($model->status)->toBe(PaymentStatus::Paid)
        ->and($model->gateway_status)->toBe('settlement')
        ->and($model->isPaid())->toBeTrue();
});

it('preserves the historical item snapshot when the book price changes', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);

    DB::table('books')->where('id', $book)->update(['price' => 75000, 'title' => 'Judul Baru']);

    $snapshot = OrderItem::findOrFail($item);
    $currentBook = Book::findOrFail($book);

    expect($snapshot->unit_price)->toBe(45000)
        ->and($snapshot->book_title)->toBe('Buku Test')
        ->and($currentBook->price)->toBe(75000)
        ->and($snapshot->book->price)->toBe(75000); // relation reads live data, snapshot stays untouched
});

it('scopes orders by buyer and status', function () {
    $buyerA = $this->makeUser('a@test.local');
    $buyerB = $this->makeUser('b@test.local');
    $first = $this->makeOrder($buyerA, 'IKP-20261129-301');
    $this->makeOrder($buyerB, 'IKP-20261129-302');
    DB::table('orders')->where('id', $first)->update(['status' => 'paid']);

    expect(Order::forBuyer($buyerA)->pluck('reference')->all())->toBe(['IKP-20261129-301'])
        ->and(Order::withStatus(OrderStatus::Paid)->count())->toBe(1)
        ->and(Order::awaitingPayment()->count())->toBe(1);
});

it('counts multiple attempts and keeps monetary values as integers', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);
    $this->makePayment($order, 'MID-MULTI-001');
    $this->makePayment($order, 'MID-MULTI-002');

    $model = Order::findOrFail($order);

    expect($model->payments()->count())->toBe(2)
        ->and($model->subtotal)->toBeInt()
        ->and($model->total)->toBeInt()
        ->and($model->payments()->first()->amount)->toBeInt();
});

it('links notifications to their payment', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);
    $payment = $this->makePayment($order);
    DB::table('payment_notifications')->insert([
        'payment_id' => $payment,
        'provider' => 'midtrans',
        'merchant_reference' => 'MID-NOTIF-001',
        'gateway_status' => 'settlement',
        'gross_amount' => 45000,
        'payload_hash' => str_repeat('a', 64),
        'signature_verified' => true,
        'processing_result' => 'accepted',
    ]);

    $model = PaymentNotification::where('merchant_reference', 'MID-NOTIF-001')->firstOrFail();

    expect($model->payment->id)->toBe($payment)
        ->and((bool) $model->signature_verified)->toBeTrue()
        ->and($model->gross_amount)->toBeInt()
        ->and($model->payment->notifications()->count())->toBe(1);
});
