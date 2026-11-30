<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Database\Seeders\Development\Support\DevelopmentData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Seeders\Concerns\SeedsDevelopmentData;

uses(RefreshDatabase::class, SeedsDevelopmentData::class);

beforeEach(function () {
    $this->freezeDevelopmentClock();
    $this->seedDevelopmentData();
});

afterEach(function () {
    $this->releaseDevelopmentClock();
});

it('keeps every payment amount equal to its order total', function () {
    foreach (Payment::query()->with('order')->get() as $payment) {
        expect($payment->amount)->toBe($payment->order->total)
            ->and($payment->currency)->toBe($payment->order->currency);
    }
});

it('never stores two successful payments for one order', function () {
    foreach (Order::query()->get() as $order) {
        expect($order->payments()->where('status', PaymentStatus::Paid)->count())->toBeLessThanOrEqual(1);
    }
});

it('aligns order status with the approved payment lifecycle', function () {
    $paid = Order::query()->where('reference', DevelopmentData::ORDER_PAID)->firstOrFail();
    $pending = Order::query()->where('reference', DevelopmentData::ORDER_AWAITING)->firstOrFail();
    $failed = Order::query()->where('reference', DevelopmentData::ORDER_FAILED)->firstOrFail();
    $expired = Order::query()->where('reference', DevelopmentData::ORDER_EXPIRED)->firstOrFail();
    $cancelled = Order::query()->where('reference', DevelopmentData::ORDER_CANCELLED)->firstOrFail();

    expect($paid->status)->toBe(OrderStatus::Paid)
        ->and($paid->paid_at)->not->toBeNull()
        ->and($pending->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($failed->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($expired->status)->toBe(OrderStatus::Expired)
        ->and($cancelled->status)->toBe(OrderStatus::Cancelled)
        ->and($cancelled->cancelled_at)->not->toBeNull();
});

it('keeps retry attempts historical and creates a fresh pending attempt', function () {
    $order = Order::query()->where('reference', DevelopmentData::ORDER_RETRY)->firstOrFail();

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->payments()->count())->toBe(3)
        ->and($order->payments()->where('status', PaymentStatus::Pending)->count())->toBe(1)
        ->and($order->payments()->distinct()->count('merchant_reference'))->toBe(3);
});

it('keeps the cross-buyer scenario separate', function () {
    $buyerAOrder = Order::query()->where('reference', DevelopmentData::ORDER_PAID)->firstOrFail();
    $buyerBOrder = Order::query()->where('reference', DevelopmentData::ORDER_OTHER_BUYER)->firstOrFail();

    expect($buyerAOrder->buyer_user_id)->not->toBe($buyerBOrder->buyer_user_id);
});
