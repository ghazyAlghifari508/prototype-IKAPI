<?php

use App\Enums\EarningStatus;
use App\Enums\PublisherStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Book;
use App\Models\OrderItem;
use App\Models\PublisherBankAccount;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function financeEarning(PublisherProfile $profile, int $net, EarningStatus $status = EarningStatus::Available, ?DateTimeInterface $availableAt = null): PublisherEarning
{
    $book = Book::factory()->create([
        'publisher_profile_id' => $profile->id,
        'price' => $net,
    ]);

    $item = OrderItem::factory()->create(['book_id' => $book->id]);

    return PublisherEarning::factory()->create([
        'order_item_id' => $item->id,
        'publisher_profile_id' => $profile->id,
        'gross_amount' => $net,
        'platform_fee_amount' => 0,
        'net_amount' => $net,
        'status' => $status,
        'available_at' => $availableAt ?? now(),
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->publisher()->create();
    $this->profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $this->user->id,
        'status' => PublisherStatus::Approved,
    ]);
    $this->account = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $this->profile->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder' => 'PT Penerbit Uji',
        'is_primary' => true,
    ]);
});

it('renders the finance page with balances aggregated from the publisher earnings', function () {
    financeEarning($this->profile, 300000, EarningStatus::Available);
    financeEarning($this->profile, 100000, EarningStatus::Pending);
    financeEarning($this->profile, 50000, EarningStatus::Reserved);
    financeEarning($this->profile, 20000, EarningStatus::Withdrawn);
    financeEarning($this->profile, 999999, EarningStatus::Reversed);

    $this->actingAs($this->user)
        ->get(route('publisher.payouts'))
        ->assertOk()
        ->assertViewIs('publisher.finance')
        ->assertViewHas('portal', function (array $portal): bool {
            return $portal['serverBacked'] === true
                && $portal['minWithdrawal'] === 100000
                && $portal['verifyThreshold'] === 5000000
                && $portal['balances'] === [
                    'net' => 470000,
                    'available' => 300000,
                    'pending' => 100000,
                    'reserved' => 50000,
                    'withdrawn' => 20000,
                ]
                && count($portal['earnings']) === 5
                && $portal['withdrawals'] === []
                && count($portal['bankAccounts']) === 1
                && $portal['bankAccounts'][0]['number'] === '1234567890'
                && $portal['bankAccounts'][0]['is_primary'] === true;
        });
});

it('lists the withdrawals of the profile with their masked account and status history', function () {
    $withdrawal = Withdrawal::factory()->create([
        'publisher_profile_id' => $this->profile->id,
        'amount' => 250000,
        'status' => WithdrawalStatus::UnderReview,
        'bank_name' => 'BCA',
        'bank_account_number' => '9876543210',
        'bank_account_holder' => 'PT Penerbit Uji',
        'requested_at' => now()->subDays(2),
    ]);

    WithdrawalStatusHistory::factory()->create([
        'withdrawal_id' => $withdrawal->id,
        'from_status' => null,
        'to_status' => WithdrawalStatus::Requested,
        'actor_user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('publisher.payouts'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal) use ($withdrawal): bool {
            $row = $portal['withdrawals'][0] ?? null;

            return $row !== null
                && $row['number'] === 'WDR-'.$withdrawal->id
                && $row['amount'] === 250000
                && $row['status'] === 'under_review'
                && $row['masked'] === '•••• 3210'
                && $row['holder'] === 'PT Penerbit Uji'
                && count($row['histories']) === 1
                && $row['histories'][0]['to_status'] === 'requested';
        });
});

it('requests a withdrawal, reserves the oldest available earnings and records the history', function () {
    $oldest = financeEarning($this->profile, 100000, EarningStatus::Available, now()->subDays(10));
    $middle = financeEarning($this->profile, 60000, EarningStatus::Available, now()->subDays(5));
    $newest = financeEarning($this->profile, 40000, EarningStatus::Available, now()->subDay());

    $response = $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 100000,
            'bank_account_id' => $this->account->id,
            'note' => 'Pencairan rutin',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true);

    $withdrawal = Withdrawal::query()->sole();

    $response
        ->assertJsonPath('data.withdrawal.number', 'WDR-'.$withdrawal->id)
        ->assertJsonPath('data.withdrawal.masked', '•••• 7890')
        ->assertJsonPath('data.balances.available', 100000)
        ->assertJsonPath('data.balances.reserved', 100000)
        ->assertJsonPath('data.withdrawals.0.id', $withdrawal->id);

    expect($withdrawal->publisher_profile_id)->toBe($this->profile->id)
        ->and($withdrawal->amount)->toBe(100000)
        ->and($withdrawal->status)->toBe(WithdrawalStatus::Requested)
        ->and($withdrawal->requested_at)->not->toBeNull()
        ->and($withdrawal->bank_name)->toBe('BCA')
        ->and($withdrawal->bank_account_number)->toBe('1234567890')
        ->and($withdrawal->bank_account_holder)->toBe('PT Penerbit Uji');

    /* Only the oldest earning was needed: the rest stays available and unlinked. */
    expect($oldest->refresh())
        ->status->toBe(EarningStatus::Reserved)
        ->withdrawal_id->toBe($withdrawal->id)
        ->and($middle->refresh())
        ->status->toBe(EarningStatus::Available)
        ->withdrawal_id->toBeNull()
        ->and($newest->refresh())
        ->status->toBe(EarningStatus::Available)
        ->withdrawal_id->toBeNull();

    $history = WithdrawalStatusHistory::query()->sole();

    expect($history->withdrawal_id)->toBe($withdrawal->id)
        ->and($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe(WithdrawalStatus::Requested)
        ->and($history->actor_user_id)->toBe($this->user->id);
});

it('ignores a client supplied status or requested_at when creating the withdrawal', function () {
    financeEarning($this->profile, 150000, EarningStatus::Available);

    $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 100000,
            'bank_account_id' => $this->account->id,
            'status' => 'completed',
            'requested_at' => '2000-01-01 00:00:00',
            'publisher_profile_id' => 999999,
        ])
        ->assertOk();

    $withdrawal = Withdrawal::query()->sole();

    expect($withdrawal->status)->toBe(WithdrawalStatus::Requested)
        ->and($withdrawal->publisher_profile_id)->toBe($this->profile->id)
        ->and($withdrawal->requested_at->year)->toBe((int) now()->year);
});

it('refuses an amount above the available balance with a conflict', function () {
    $earning = financeEarning($this->profile, 100000, EarningStatus::Available);

    $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 500000,
            'bank_account_id' => $this->account->id,
        ])
        ->assertStatus(409)
        ->assertJsonPath('ok', false)
        ->assertJsonPath('code', 'insufficient_balance');

    expect(Withdrawal::query()->count())->toBe(0)
        ->and($earning->refresh()->status)->toBe(EarningStatus::Available);
});

it('refuses an amount below the minimum and a missing bank account', function () {
    financeEarning($this->profile, 300000, EarningStatus::Available);

    $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 50000,
            'bank_account_id' => $this->account->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('amount');

    $this->account->delete();

    $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 100000,
            'bank_account_id' => 1,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'bank_account_required');

    expect(Withdrawal::query()->count())->toBe(0);
});

it('never counts another publisher earnings or bank account', function () {
    financeEarning($this->profile, 200000, EarningStatus::Available);

    $otherProfile = PublisherProfile::factory()->approved()->create();
    financeEarning($otherProfile, 5000000, EarningStatus::Available);
    $otherAccount = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $otherProfile->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('publisher.payouts'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal) use ($otherAccount): bool {
            return $portal['balances']['available'] === 200000
                && $portal['balances']['net'] === 200000
                && count($portal['withdrawals']) === 0
                && count($portal['bankAccounts']) === 1
                && $portal['bankAccounts'][0]['id'] === $this->account->id
                && $portal['bankAccounts'][0]['id'] !== $otherAccount->id;
        });

    $this->actingAs($this->user)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 100000,
            'bank_account_id' => $otherAccount->id,
        ])
        ->assertStatus(403);

    expect(Withdrawal::query()->count())->toBe(0)
        ->and(PublisherEarning::query()->where('status', EarningStatus::Reserved)->count())->toBe(0);
});

it('keeps the finance page and withdrawals behind the publisher guard', function () {
    $buyer = User::factory()->buyer()->create();

    $this->get(route('publisher.payouts'))->assertRedirect(route('login'));

    $this->actingAs($buyer)->get(route('publisher.payouts'))->assertForbidden();

    $this->actingAs($buyer)
        ->postJson(route('publisher.payouts.store'), [
            'amount' => 100000,
            'bank_account_id' => $this->account->id,
        ])
        ->assertForbidden();
});

it('renders the finance page for an approved publisher without earnings or accounts', function () {
    PublisherBankAccount::query()->delete();

    $this->actingAs($this->user)
        ->get(route('publisher.payouts'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal): bool {
            return $portal['balances'] === [
                'net' => 0,
                'available' => 0,
                'pending' => 0,
                'reserved' => 0,
                'withdrawn' => 0,
            ]
                && $portal['earnings'] === []
                && $portal['withdrawals'] === []
                && $portal['bankAccounts'] === [];
        });
});
