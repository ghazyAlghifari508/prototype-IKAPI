<?php

use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\BookEntitlement;
use App\Models\Bookmark;
use App\Models\OrderItem;
use App\Models\ReadingProgress;
use App\Models\User;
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

it('derives every entitlement from a paid order item', function () {
    foreach (BookEntitlement::query()->with('orderItem.order')->get() as $entitlement) {
        $item = $entitlement->orderItem;

        expect($entitlement->status)->toBe(EntitlementStatus::Active)
            ->and($item)->not->toBeNull()
            ->and($item->order->status)->toBe(OrderStatus::Paid)
            ->and($item->order->buyer_user_id)->toBe($entitlement->user_id)
            ->and($item->book_id)->toBe($entitlement->book_id)
            ->and($item->order->payments()->where('status', PaymentStatus::Paid)->exists())->toBeTrue();
    }
});

it('has no entitlement attached to an unpaid order item', function () {
    $unpaidItemIds = OrderItem::query()
        ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Paid))
        ->pluck('id');

    expect($unpaidItemIds)->not->toBeEmpty()
        ->and(BookEntitlement::query()->whereIn('order_item_id', $unpaidItemIds)->count())->toBe(0);
});

it('provides the empty library scenario with no progress or bookmarks', function () {
    $buyer = User::query()->where('email', DevelopmentData::BUYER_EMPTY_EMAIL)->firstOrFail();

    expect($buyer->entitlements()->count())->toBe(0)
        ->and(ReadingProgress::query()->where('user_id', $buyer->id)->count())->toBe(0)
        ->and(Bookmark::query()->where('user_id', $buyer->id)->count())->toBe(0);
});

it('keeps progress and bookmarks inside owned entitlements', function () {
    foreach (ReadingProgress::query()->get() as $progress) {
        expect(BookEntitlement::query()
            ->where('user_id', $progress->user_id)
            ->where('book_id', $progress->book_id)
            ->where('status', EntitlementStatus::Active)
            ->exists())->toBeTrue()
            ->and($progress->progress_percent)->toBeGreaterThanOrEqual(0)
            ->and($progress->progress_percent)->toBeLessThanOrEqual(100);
    }

    foreach (Bookmark::query()->get() as $bookmark) {
        expect(BookEntitlement::query()
            ->where('user_id', $bookmark->user_id)
            ->where('book_id', $bookmark->book_id)
            ->where('status', EntitlementStatus::Active)
            ->exists())->toBeTrue();
    }

    expect(ReadingProgress::query()->where('progress_percent', 100)->whereNotNull('completed_at')->exists())->toBeTrue()
        ->and(ReadingProgress::query()->where('progress_percent', '<', 100)->whereNotNull('completed_at')->exists())->toBeFalse();
});

it('does not create a revoked entitlement because revocation is unapproved', function () {
    expect(BookEntitlement::query()->where('status', EntitlementStatus::Revoked)->count())->toBe(0);
});
