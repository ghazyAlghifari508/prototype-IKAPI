<?php

use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Order;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Withdrawal;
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

it('has one earning per paid order item and none for unpaid items', function () {
    $paidItemIds = Order::query()
        ->where('status', OrderStatus::Paid)
        ->with('items')
        ->get()
        ->flatMap(fn (Order $order) => $order->items->pluck('id'));

    expect(PublisherEarning::query()->count())->toBe($paidItemIds->count())
        ->and(PublisherEarning::query()->whereIn('order_item_id', $paidItemIds)->count())->toBe($paidItemIds->count())
        ->and(PublisherEarning::query()->distinct()->count('order_item_id'))->toBe($paidItemIds->count());
});

it('reconciles reserved earnings with open withdrawal amounts', function () {
    foreach (PublisherProfile::query()->get() as $publisher) {
        $reserved = (int) PublisherEarning::query()
            ->where('publisher_profile_id', $publisher->id)
            ->where('status', EarningStatus::Reserved)
            ->sum('net_amount');

        $openWithdrawals = (int) Withdrawal::query()
            ->where('publisher_profile_id', $publisher->id)
            ->whereIn('status', [WithdrawalStatus::Requested, WithdrawalStatus::UnderReview, WithdrawalStatus::Approved])
            ->sum('amount');

        expect($reserved)->toBe($openWithdrawals);
    }
});

it('reconciles completed withdrawals with withdrawn earnings', function () {
    foreach (Withdrawal::query()->where('status', WithdrawalStatus::Completed)->get() as $withdrawal) {
        $withdrawn = (int) PublisherEarning::query()
            ->where('withdrawal_id', $withdrawal->id)
            ->where('status', EarningStatus::Withdrawn)
            ->sum('net_amount');

        expect($withdrawn)->toBe($withdrawal->amount);
    }
});

it('keeps available balance non-negative and derived from earnings', function () {
    $buyerSpend = (int) Order::query()->where('status', OrderStatus::Paid)->sum('total');
    $netEarnings = (int) PublisherEarning::query()->sum('net_amount');

    expect($netEarnings)->toBeLessThanOrEqual($buyerSpend)
        ->and(PublisherEarning::query()->where('net_amount', '<', 0)->exists())->toBeFalse();

    $publisher = PublisherProfile::query()->where('slug', DevelopmentData::PUBLISHER_D_SLUG)->firstOrFail();

    expect(PublisherEarning::query()->where('publisher_profile_id', $publisher->id)->count())->toBe(0)
        ->and(Withdrawal::query()->where('publisher_profile_id', $publisher->id)->count())->toBe(0);
});

it('keeps every earning and withdrawal with its own publisher', function () {
    foreach (PublisherEarning::query()->with('orderItem')->get() as $earning) {
        expect($earning->publisher_profile_id)->toBe($earning->orderItem->publisher_profile_id)
            ->and($earning->net_amount)->toBe($earning->gross_amount - $earning->platform_fee_amount);

        if ($earning->withdrawal_id !== null) {
            $withdrawal = Withdrawal::query()->findOrFail($earning->withdrawal_id);
            expect($withdrawal->publisher_profile_id)->toBe($earning->publisher_profile_id);
        }
    }
});

it('provides every approved withdrawal lifecycle state exactly once', function () {
    expect(Withdrawal::query()->where('status', WithdrawalStatus::Requested)->count())->toBe(1)
        ->and(Withdrawal::query()->where('status', WithdrawalStatus::UnderReview)->count())->toBe(1)
        ->and(Withdrawal::query()->where('status', WithdrawalStatus::Approved)->count())->toBe(1)
        ->and(Withdrawal::query()->where('status', WithdrawalStatus::Rejected)->count())->toBe(1)
        ->and(Withdrawal::query()->where('status', WithdrawalStatus::Completed)->count())->toBe(1);
});
