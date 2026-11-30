<?php

use App\Enums\EarningStatus;
use App\Enums\WithdrawalStatus;
use App\Models\PublisherEarning;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('links earnings to publisher, source order item and withdrawal', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);
    $withdrawal = $this->makeWithdrawal($publisher);
    $earning = $this->makeEarning($publisher, $item, 45000, 'available');
    DB::table('publisher_earnings')->where('id', $earning)->update(['withdrawal_id' => $withdrawal]);

    $model = PublisherEarning::findOrFail($earning);

    expect($model->publisherProfile->id)->toBe($publisher)
        ->and($model->orderItem->id)->toBe($item)
        ->and($model->withdrawal->id)->toBe($withdrawal)
        ->and($model->status)->toBe(EarningStatus::Available)
        ->and($model->net_amount)->toBeInt()->toBe(45000)
        ->and($model->gross_amount)->toBeInt()
        ->and($model->platform_fee_amount)->toBeInt();
});

it('scopes earnings per publisher and by available status', function () {
    $publisherA = $this->makePublisher(null, 'fin-a');
    $publisherB = $this->makePublisher(null, 'fin-b');
    $buyer = $this->makeUser();
    $bookA1 = $this->makeBook($publisherA, 'fin-buku-a1');
    $bookA2 = $this->makeBook($publisherA, 'fin-buku-a2');
    $bookB = $this->makeBook($publisherB, 'fin-buku-b');
    $itemA1 = $this->makeOrderItem($this->makeOrder($buyer, 'IKP-FIN-001'), $bookA1, $publisherA);
    $itemA2 = $this->makeOrderItem($this->makeOrder($buyer, 'IKP-FIN-002'), $bookA2, $publisherA);
    $itemB = $this->makeOrderItem($this->makeOrder($buyer, 'IKP-FIN-003'), $bookB, $publisherB);

    $this->makeEarning($publisherA, $itemA1, 45000, 'available');
    $this->makeEarning($publisherA, $itemA2, 58000, 'pending');
    $this->makeEarning($publisherB, $itemB, 58000, 'available');

    expect(PublisherEarning::forPublisher($publisherA)->count())->toBe(2)
        ->and(PublisherEarning::forPublisher($publisherA)->available()->count())->toBe(1)
        ->and(PublisherEarning::available()->count())->toBe(2);
});

it('encrypts withdrawal bank snapshots and hides them from serialization', function () {
    $publisher = $this->makePublisher();
    $withdrawal = Withdrawal::create([
        'publisher_profile_id' => $publisher,
        'amount' => 100000,
        'bank_name' => 'BCA',
        'bank_account_number' => '5220394892',
        'bank_account_holder' => 'PT Kiblat Buku Utama',
        'requested_at' => now(),
    ]);

    $raw = DB::table('withdrawals')->where('id', $withdrawal->id)->value('bank_account_number');

    expect($raw)->not->toBe('5220394892')
        ->and($withdrawal->fresh()->bank_account_number)->toBe('5220394892')
        ->and($withdrawal->fresh()->bank_account_holder)->toBe('PT Kiblat Buku Utama')
        ->and($withdrawal->toArray())->not->toHaveKey('bank_account_number')
        ->and($withdrawal->toArray())->not->toHaveKey('proof_path')
        ->and($withdrawal->amount)->toBeInt();
});

it('links withdrawals to publisher, reviewer and status history', function () {
    $publisher = $this->makePublisher();
    $admin = $this->makeUser('admin@test.local');
    $id = $this->makeWithdrawal($publisher);
    DB::table('withdrawals')->where('id', $id)->update([
        'status' => 'completed',
        'reviewed_by_user_id' => $admin,
        'reviewed_at' => now(),
        'completed_at' => now(),
    ]);
    DB::table('withdrawal_status_histories')->insert([
        'withdrawal_id' => $id,
        'from_status' => 'approved',
        'to_status' => 'completed',
        'actor_user_id' => $admin,
    ]);

    $model = Withdrawal::with(['publisherProfile', 'reviewer', 'histories'])->findOrFail($id);
    $history = WithdrawalStatusHistory::firstOrFail();

    expect($model->publisherProfile->id)->toBe($publisher)
        ->and($model->reviewer->id)->toBe($admin)
        ->and($model->histories)->toHaveCount(1)
        ->and($model->status)->toBe(WithdrawalStatus::Completed)
        ->and($history->from_status)->toBe(WithdrawalStatus::Approved)
        ->and($history->to_status)->toBe(WithdrawalStatus::Completed)
        ->and($history->actor->id)->toBe($admin);
});

it('keeps reviewer nullable and scopes withdrawals by publisher and status', function () {
    $publisher = $this->makePublisher();
    $other = $this->makePublisher(null, 'fin-other');
    $first = $this->makeWithdrawal($publisher);
    $this->makeWithdrawal($other);

    expect(Withdrawal::findOrFail($first)->reviewer)->toBeNull()
        ->and(Withdrawal::forPublisher($publisher)->count())->toBe(1)
        ->and(Withdrawal::withStatus(WithdrawalStatus::Requested)->count())->toBe(2);
});
