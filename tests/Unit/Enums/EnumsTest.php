<?php

use App\Enums\AccountStatus;
use App\Enums\BookStatus;
use App\Enums\ContentStatus;
use App\Enums\EarningStatus;
use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PublisherStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;

it('matches approved backing values for every shared enum', function () {
    expect(array_column(UserRole::cases(), 'value'))->toBe(['buyer', 'publisher', 'admin'])
        ->and(array_column(AccountStatus::cases(), 'value'))->toBe(['active', 'inactive', 'suspended'])
        ->and(array_column(PublisherStatus::cases(), 'value'))->toBe(['pending', 'approved', 'rejected'])
        ->and(array_column(BookStatus::cases(), 'value'))->toBe(['draft', 'published', 'taken_down', 'archived'])
        ->and(array_column(OrderStatus::cases(), 'value'))->toBe(['awaiting_payment', 'paid', 'cancelled', 'expired'])
        ->and(array_column(PaymentStatus::cases(), 'value'))->toBe(['pending', 'paid', 'failed', 'expired', 'cancelled'])
        ->and(array_column(EntitlementStatus::cases(), 'value'))->toBe(['active', 'revoked'])
        ->and(array_column(WithdrawalStatus::cases(), 'value'))->toBe(['requested', 'under_review', 'approved', 'rejected', 'completed'])
        ->and(array_column(ReviewStatus::cases(), 'value'))->toBe(['published', 'hidden', 'removed'])
        ->and(array_column(ReportStatus::cases(), 'value'))->toBe(['pending', 'actioned', 'dismissed'])
        ->and(array_column(EarningStatus::cases(), 'value'))->toBe(['pending', 'available', 'reserved', 'withdrawn', 'reversed'])
        ->and(array_column(ContentStatus::cases(), 'value'))->toBe(['draft', 'published', 'archived']);
});

it('exposes pure lifecycle helpers without enforcing transitions', function () {
    expect(OrderStatus::Paid->isTerminal())->toBeTrue()
        ->and(OrderStatus::AwaitingPayment->isTerminal())->toBeFalse()
        ->and(OrderStatus::AwaitingPayment->isPayable())->toBeTrue()
        ->and(PaymentStatus::Paid->isSuccessful())->toBeTrue()
        ->and(PaymentStatus::Pending->isTerminal())->toBeFalse()
        ->and(EntitlementStatus::Active->isActive())->toBeTrue()
        ->and(WithdrawalStatus::Completed->isTerminal())->toBeTrue()
        ->and(WithdrawalStatus::Approved->isOpen())->toBeTrue()
        ->and(ReviewStatus::Hidden->isVisible())->toBeFalse()
        ->and(ReportStatus::Pending->isOpen())->toBeTrue()
        ->and(EarningStatus::Available->isWithdrawable())->toBeTrue()
        ->and(ContentStatus::Published->isPublished())->toBeTrue();
});
