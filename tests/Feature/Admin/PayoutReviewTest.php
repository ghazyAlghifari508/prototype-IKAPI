<?php

use App\Enums\EarningStatus;
use App\Enums\WithdrawalStatus;
use App\Models\AdminAuditLog;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->publisher = PublisherProfile::factory()->approved()->create([
        'publisher_name' => 'PT Uji Pencairan',
        'ikapi_member_number' => '123/JBA/2021',
    ]);
    $this->withdrawal = Withdrawal::factory()->create([
        'publisher_profile_id' => $this->publisher->id,
        'amount' => 500000,
        'status' => WithdrawalStatus::Requested,
        'bank_name' => 'BCA',
        'bank_account_number' => '5220394892',
        'bank_account_holder' => 'PT Uji Pencairan',
    ]);
});

/**
 * A reserved earning linked to the withdrawal, the row reject/complete act on.
 */
function reservedEarning(Withdrawal $withdrawal, int $gross = 750000): PublisherEarning
{
    return PublisherEarning::factory()->create([
        'publisher_profile_id' => $withdrawal->publisher_profile_id,
        'withdrawal_id' => $withdrawal->id,
        'gross_amount' => $gross,
        'platform_fee_amount' => 0,
        'net_amount' => $gross,
        'status' => EarningStatus::Reserved,
        'available_at' => now(),
    ]);
}

it('lists withdrawal requests from the database with reserved royalty', function () {
    reservedEarning($this->withdrawal);

    $account = (string) $this->withdrawal->bank_account_number;

    $this->actingAs($this->admin)
        ->get(route('admin.payouts'))
        ->assertOk()
        ->assertViewIs('admin.payouts')
        ->assertSee('PT Uji Pencairan')
        ->assertViewHas('portal', function (array $portal) use ($account): bool {
            $row = $portal['payouts'][0];

            return $portal['serverBacked'] === true
                && $row['id'] === 'WD-'.str_pad((string) $this->withdrawal->id, 4, '0', STR_PAD_LEFT)
                && $row['withdrawalId'] === $this->withdrawal->id
                && $row['publisher'] === 'PT Uji Pencairan'
                && $row['member'] === '123/JBA/2021'
                && $row['bank'] === 'BCA'
                && $row['account'] === '•••• '.substr($account, -4)
                && $row['accountFull'] === $account
                && $row['holder'] === 'PT Uji Pencairan'
                && $row['amount'] === 500000
                && $row['status'] === 'diajukan'
                && $row['date'] === $this->withdrawal->requested_at->timezone('Asia/Jakarta')->format('Y-m-d')
                && str_ends_with($row['dateText'], 'WIB')
                && $row['royalty'] === ['gross' => 750000, 'previous' => 0, 'requested' => 500000, 'remaining' => 250000]
                && str_contains($portal['endpoints']['process'], '__ID__')
                && str_contains($portal['endpoints']['approve'], '__ID__')
                && str_contains($portal['endpoints']['reject'], '__ID__')
                && str_contains($portal['endpoints']['complete'], '__ID__');
        });
});

it('renders an empty queue for a fresh administrator', function () {
    Withdrawal::query()->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.payouts'))
        ->assertOk()
        ->assertViewHas('portal', fn (array $portal): bool => $portal['payouts'] === []);
});

it('moves a requested withdrawal under review and records history and audit', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.process', $this->withdrawal))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.withdrawal.id', $this->withdrawal->id)
        ->assertJsonPath('data.withdrawal.status', 'under_review');

    expect($this->withdrawal->refresh()->status)->toBe(WithdrawalStatus::UnderReview)
        ->and(WithdrawalStatusHistory::query()
            ->where('withdrawal_id', $this->withdrawal->id)
            ->where('from_status', 'requested')
            ->where('to_status', 'under_review')
            ->where('actor_user_id', $this->admin->id)
            ->exists())->toBeTrue()
        ->and(AdminAuditLog::query()
            ->where('action', 'withdrawal.processed')
            ->where('target_type', 'withdrawal')
            ->where('target_id', $this->withdrawal->id)
            ->where('actor_user_id', $this->admin->id)
            ->exists())->toBeTrue();
});

it('approves a withdrawal from requested and from under review', function () {
    $second = Withdrawal::factory()->underReview()->create([
        'publisher_profile_id' => $this->publisher->id,
        'amount' => 300000,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.approve', $this->withdrawal))
        ->assertOk()
        ->assertJsonPath('data.withdrawal.status', 'approved');

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.approve', $second))
        ->assertOk()
        ->assertJsonPath('data.withdrawal.status', 'approved');

    $first = $this->withdrawal->refresh();

    expect($first->status)->toBe(WithdrawalStatus::Approved)
        ->and($first->reviewed_by_user_id)->toBe($this->admin->id)
        ->and($first->reviewed_at)->not->toBeNull()
        ->and(WithdrawalStatusHistory::query()
            ->where('withdrawal_id', $first->id)
            ->where('to_status', 'approved')
            ->exists())->toBeTrue()
        ->and(AdminAuditLog::query()
            ->where('action', 'withdrawal.approved')
            ->where('target_id', $first->id)
            ->exists())->toBeTrue();
});

it('rejects a withdrawal with a reason and releases the reserved earnings', function () {
    $earning = reservedEarning($this->withdrawal);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.reject', $this->withdrawal), [
            'reason' => 'Rekening tujuan tidak dapat diverifikasi.',
        ])
        ->assertOk()
        ->assertJsonPath('data.withdrawal.status', 'rejected');

    $fresh = $this->withdrawal->refresh();
    $earning->refresh();

    expect($fresh->status)->toBe(WithdrawalStatus::Rejected)
        ->and($fresh->rejection_reason)->toBe('Rekening tujuan tidak dapat diverifikasi.')
        ->and($fresh->reviewed_by_user_id)->toBe($this->admin->id)
        ->and($fresh->reviewed_at)->not->toBeNull()
        ->and($earning->status)->toBe(EarningStatus::Available)
        ->and($earning->withdrawal_id)->toBeNull()
        ->and(WithdrawalStatusHistory::query()
            ->where('withdrawal_id', $fresh->id)
            ->where('to_status', 'rejected')
            ->where('actor_user_id', $this->admin->id)
            ->exists())->toBeTrue()
        ->and(AdminAuditLog::query()
            ->where('action', 'withdrawal.rejected')
            ->where('target_id', $fresh->id)
            ->exists())->toBeTrue();
});

it('completes an approved withdrawal, stores the proof and settles earnings', function () {
    Storage::fake('public');

    $this->withdrawal->forceFill([
        'status' => WithdrawalStatus::Approved,
        'reviewed_by_user_id' => $this->admin->id,
        'reviewed_at' => now()->subHour(),
    ])->save();

    $earning = reservedEarning($this->withdrawal);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.complete', $this->withdrawal), [
            'proof' => UploadedFile::fake()->create('bukti-transfer.pdf', 120, 'application/pdf'),
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.withdrawal.status', 'completed')
        ->assertJsonPath('data.withdrawal.proofName', fn (string $name): bool => str_ends_with($name, '.pdf'));

    $fresh = $this->withdrawal->refresh();
    $earning->refresh();

    expect($fresh->status)->toBe(WithdrawalStatus::Completed)
        ->and($fresh->completed_at)->not->toBeNull()
        ->and($fresh->proof_path)->toStartWith('payout-proofs/')
        ->and(Storage::disk('public')->exists((string) $fresh->proof_path))->toBeTrue()
        ->and($earning->status)->toBe(EarningStatus::Withdrawn)
        ->and($earning->withdrawal_id)->toBe($fresh->id)
        ->and(WithdrawalStatusHistory::query()
            ->where('withdrawal_id', $fresh->id)
            ->where('to_status', 'completed')
            ->where('actor_user_id', $this->admin->id)
            ->exists())->toBeTrue()
        ->and(AdminAuditLog::query()
            ->where('action', 'withdrawal.completed')
            ->where('target_id', $fresh->id)
            ->exists())->toBeTrue();
});

it('refuses to complete a payout without linked earnings', function () {
    $this->withdrawal->forceFill(['status' => WithdrawalStatus::Approved])->save();

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.complete', $this->withdrawal))
        ->assertStatus(409);

    expect($this->withdrawal->refresh()->status)->toBe(WithdrawalStatus::Approved);
});

it('refuses invalid transitions with a conflict', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.complete', $this->withdrawal))
        ->assertStatus(409);

    $this->withdrawal->forceFill([
        'status' => WithdrawalStatus::Completed,
        'completed_at' => now(),
    ])->save();

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.process', $this->withdrawal))
        ->assertStatus(409);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.approve', $this->withdrawal))
        ->assertStatus(409);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.reject', $this->withdrawal), ['reason' => 'Sudah final.'])
        ->assertStatus(409);

    expect($this->withdrawal->refresh()->status)->toBe(WithdrawalStatus::Completed);
});

it('validates the rejection reason and the proof file', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.reject', $this->withdrawal), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.reject', $this->withdrawal), ['reason' => 'no'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    $this->withdrawal->forceFill(['status' => WithdrawalStatus::Approved])->save();
    reservedEarning($this->withdrawal);

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.complete', $this->withdrawal), [
            'proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('proof');

    $this->actingAs($this->admin)
        ->postJson(route('admin.payouts.complete', $this->withdrawal), [
            'proof' => UploadedFile::fake()->create('bukti-besar.pdf', 6000, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('proof');
});

it('denies non-administrators on the payout page and its decisions', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.payouts'))->assertForbidden();
    $this->actingAs($buyer)
        ->postJson(route('admin.payouts.process', $this->withdrawal))
        ->assertForbidden();
    $this->actingAs($buyer)
        ->postJson(route('admin.payouts.complete', $this->withdrawal))
        ->assertForbidden();

    expect($this->withdrawal->refresh()->status)->toBe(WithdrawalStatus::Requested);
});
