<?php

namespace Database\Seeders\Development;

use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherBankAccount;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Carbon\CarbonImmutable;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publisher earnings and withdrawal lifecycle data.
 *
 * Earnings only exist for items of paid orders (I-11). The platform fee stays
 * at the schema default 0 because D-12 has no approved value; net therefore
 * equals gross and is structurally valid, but it is not a revenue-share claim.
 *
 * Withdrawals are keyed idempotently by (publisher, amount) because the schema
 * has no public withdrawal reference column. Amounts are unique per publisher
 * in this dataset.
 */
class FinanceSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = DevelopmentData::referenceTime();
        $admin = $this->userByEmail(DevelopmentData::ADMIN_EMAIL);

        DB::transaction(function () use ($now, $admin): void {
            $withdrawals = [];

            foreach ($this->withdrawals() as $spec) {
                $publisher = $this->publisherBySlug($spec['publisher']);
                $withdrawal = $this->ensureWithdrawal($publisher, $spec, $now, $admin->id);
                $this->ensureHistory($withdrawal, $publisher, $spec, $now, $admin->id);
                $withdrawals[$spec['publisher'].'|'.$spec['amount']] = $withdrawal;
            }

            foreach ($this->earnings() as $spec) {
                $this->ensureEarning($spec, $withdrawals);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function ensureWithdrawal(PublisherProfile $publisher, array $spec, CarbonImmutable $now, int $adminId): Withdrawal
    {
        $account = PublisherBankAccount::query()
            ->where('publisher_profile_id', $publisher->id)
            ->where('is_primary', true)
            ->first();

        if ($account === null) {
            $this->conflict("Withdrawal {$publisher->slug}/{$spec['amount']} needs a primary bank account. Run PublisherSeeder first.");
        }

        $withdrawal = Withdrawal::query()
            ->where('publisher_profile_id', $publisher->id)
            ->where('amount', $spec['amount'])
            ->first();

        $requestedAt = $now->subDays($spec['requested_days_ago']);
        $reviewedAt = $spec['reviewed_days_ago'] === null ? null : $now->subDays($spec['reviewed_days_ago']);
        $completedAt = $spec['completed_days_ago'] === null ? null : $now->subDays($spec['completed_days_ago']);

        if ($withdrawal !== null) {
            if ($withdrawal->publisher_profile_id !== $publisher->id) {
                $this->conflict(sprintf(
                    'Withdrawal %s/%d belongs to publisher #%d, expected #%d.',
                    $publisher->slug,
                    $spec['amount'],
                    $withdrawal->publisher_profile_id,
                    $publisher->id,
                ));
            }

            return $withdrawal;
        }

        return Withdrawal::factory()->create([
            'publisher_profile_id' => $publisher->id,
            'amount' => $spec['amount'],
            'status' => $spec['status'],
            'bank_name' => $account->bank_name,
            'bank_account_number' => $account->account_number,
            'bank_account_holder' => $account->account_holder,
            'requested_at' => $requestedAt,
            'reviewed_by_user_id' => $reviewedAt === null ? null : $adminId,
            'reviewed_at' => $reviewedAt,
            'rejection_reason' => $spec['rejection_reason'],
            'completed_at' => $completedAt,
            'proof_path' => $spec['proof_path'],
            'created_at' => $requestedAt,
            'updated_at' => $completedAt ?? $reviewedAt ?? $requestedAt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function ensureHistory(Withdrawal $withdrawal, PublisherProfile $publisher, array $spec, CarbonImmutable $now, int $adminId): void
    {
        $requestedAt = $now->subDays($spec['requested_days_ago']);

        $transitions = [
            [
                'from_status' => null,
                'to_status' => WithdrawalStatus::Requested,
                'actor_user_id' => $publisher->user_id,
                'reason' => null,
                'created_at' => $requestedAt,
            ],
        ];

        if ($spec['reviewed_days_ago'] !== null) {
            $reviewedAt = $now->subDays($spec['reviewed_days_ago']);

            $transitions[] = [
                'from_status' => WithdrawalStatus::Requested,
                'to_status' => WithdrawalStatus::UnderReview,
                'actor_user_id' => $adminId,
                'reason' => null,
                'created_at' => $reviewedAt,
            ];

            if ($spec['status'] === WithdrawalStatus::Approved || $spec['status'] === WithdrawalStatus::Completed) {
                $transitions[] = [
                    'from_status' => WithdrawalStatus::UnderReview,
                    'to_status' => WithdrawalStatus::Approved,
                    'actor_user_id' => $adminId,
                    'reason' => null,
                    'created_at' => $reviewedAt->addHour(),
                ];
            }

            if ($spec['status'] === WithdrawalStatus::Completed && $spec['completed_days_ago'] !== null) {
                $transitions[] = [
                    'from_status' => WithdrawalStatus::Approved,
                    'to_status' => WithdrawalStatus::Completed,
                    'actor_user_id' => $adminId,
                    'reason' => null,
                    'created_at' => $now->subDays($spec['completed_days_ago']),
                ];
            }

            if ($spec['status'] === WithdrawalStatus::Rejected) {
                $transitions[] = [
                    'from_status' => WithdrawalStatus::UnderReview,
                    'to_status' => WithdrawalStatus::Rejected,
                    'actor_user_id' => $adminId,
                    'reason' => $spec['rejection_reason'],
                    'created_at' => $reviewedAt,
                ];
            }
        }

        foreach ($transitions as $transition) {
            $exists = WithdrawalStatusHistory::query()
                ->where('withdrawal_id', $withdrawal->id)
                ->where('to_status', $transition['to_status'])
                ->exists();

            if ($exists) {
                continue;
            }

            WithdrawalStatusHistory::factory()->create([
                'withdrawal_id' => $withdrawal->id,
                ...$transition,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, Withdrawal>  $withdrawals
     */
    private function ensureEarning(array $spec, array $withdrawals): void
    {
        $order = $this->orderByReference($spec['order']);
        $book = $this->bookBySlug($spec['book']);

        if ($order->status !== OrderStatus::Paid) {
            $this->conflict("Earning source order [{$spec['order']}] is not paid.");
        }

        if (! $order->payments()->where('status', PaymentStatus::Paid)->exists()) {
            $this->conflict("Earning source order [{$spec['order']}] has no paid payment.");
        }

        $item = OrderItem::query()
            ->where('order_id', $order->id)
            ->where('book_id', $book->id)
            ->first();

        if ($item === null) {
            $this->conflict("Order [{$spec['order']}] has no item for book [{$book->slug}].");
        }

        $withdrawal = $spec['withdrawal'] === null
            ? null
            : $withdrawals[$spec['withdrawal']] ?? null;

        if ($spec['withdrawal'] !== null && $withdrawal === null) {
            $this->conflict("Earning {$spec['order']}/{$spec['book']} references a missing withdrawal.");
        }

        if ($withdrawal !== null && $withdrawal->publisher_profile_id !== $item->publisher_profile_id) {
            $this->conflict('Earning withdrawal does not belong to the item publisher.');
        }

        $earning = PublisherEarning::query()->where('order_item_id', $item->id)->first();

        if ($earning !== null) {
            if ($earning->publisher_profile_id !== $item->publisher_profile_id) {
                $this->conflict(sprintf(
                    'Earning for order item #%d belongs to publisher #%d, expected #%d.',
                    $item->id,
                    $earning->publisher_profile_id,
                    $item->publisher_profile_id,
                ));
            }

            return;
        }

        PublisherEarning::factory()->create([
            'publisher_profile_id' => $item->publisher_profile_id,
            'order_item_id' => $item->id,
            'gross_amount' => $item->subtotal,
            'platform_fee_amount' => 0,
            'net_amount' => $item->subtotal,
            'status' => $spec['status'],
            'available_at' => $order->paid_at,
            'withdrawal_id' => $withdrawal?->id,
        ]);
    }

    /**
     * @return array<int, array{
     *     publisher: string,
     *     amount: int,
     *     status: WithdrawalStatus,
     *     requested_days_ago: int,
     *     reviewed_days_ago: ?int,
     *     completed_days_ago: ?int,
     *     rejection_reason: ?string,
     *     proof_path: ?string
     * }>
     */
    private function withdrawals(): array
    {
        return [
            [
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'amount' => DevelopmentData::WITHDRAWAL_COMPLETED_AMOUNT,
                'status' => WithdrawalStatus::Completed,
                'requested_days_ago' => 25,
                'reviewed_days_ago' => 24,
                'completed_days_ago' => 22,
                'rejection_reason' => null,
                'proof_path' => 'development-synthetic/withdrawal-0001-proof.pdf',
            ],
            [
                'publisher' => DevelopmentData::PUBLISHER_A_SLUG,
                'amount' => DevelopmentData::WITHDRAWAL_REQUESTED_AMOUNT,
                'status' => WithdrawalStatus::Requested,
                'requested_days_ago' => 2,
                'reviewed_days_ago' => null,
                'completed_days_ago' => null,
                'rejection_reason' => null,
                'proof_path' => null,
            ],
            [
                'publisher' => DevelopmentData::PUBLISHER_B_SLUG,
                'amount' => DevelopmentData::WITHDRAWAL_APPROVED_AMOUNT,
                'status' => WithdrawalStatus::Approved,
                'requested_days_ago' => 12,
                'reviewed_days_ago' => 10,
                'completed_days_ago' => null,
                'rejection_reason' => null,
                'proof_path' => null,
            ],
            [
                'publisher' => DevelopmentData::PUBLISHER_C_SLUG,
                'amount' => DevelopmentData::WITHDRAWAL_UNDER_REVIEW_AMOUNT,
                'status' => WithdrawalStatus::UnderReview,
                'requested_days_ago' => 5,
                'reviewed_days_ago' => 1,
                'completed_days_ago' => null,
                'rejection_reason' => null,
                'proof_path' => null,
            ],
            [
                'publisher' => DevelopmentData::PUBLISHER_C_SLUG,
                'amount' => DevelopmentData::WITHDRAWAL_REJECTED_AMOUNT,
                'status' => WithdrawalStatus::Rejected,
                'requested_days_ago' => 20,
                'reviewed_days_ago' => 18,
                'completed_days_ago' => null,
                'rejection_reason' => 'Nominal pengajuan tidak sesuai dengan saldo yang dapat dicairkan.',
                'proof_path' => null,
            ],
        ];
    }

    /**
     * @return array<int, array{order: string, book: string, status: EarningStatus, withdrawal: ?string}>
     */
    private function earnings(): array
    {
        return [
            [
                'order' => DevelopmentData::ORDER_PAID,
                'book' => DevelopmentData::BOOK_LASKAR,
                'status' => EarningStatus::Withdrawn,
                'withdrawal' => DevelopmentData::PUBLISHER_A_SLUG.'|'.DevelopmentData::WITHDRAWAL_COMPLETED_AMOUNT,
            ],
            [
                'order' => DevelopmentData::ORDER_MULTI_PUBLISHER,
                'book' => DevelopmentData::BOOK_JEJAK_SEJARAH,
                'status' => EarningStatus::Reserved,
                'withdrawal' => DevelopmentData::PUBLISHER_A_SLUG.'|'.DevelopmentData::WITHDRAWAL_REQUESTED_AMOUNT,
            ],
            [
                'order' => DevelopmentData::ORDER_MULTI_PUBLISHER,
                'book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER,
                'status' => EarningStatus::Reserved,
                'withdrawal' => DevelopmentData::PUBLISHER_B_SLUG.'|'.DevelopmentData::WITHDRAWAL_APPROVED_AMOUNT,
            ],
            [
                'order' => DevelopmentData::ORDER_OTHER_BUYER,
                'book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN,
                'status' => EarningStatus::Reserved,
                'withdrawal' => DevelopmentData::PUBLISHER_C_SLUG.'|'.DevelopmentData::WITHDRAWAL_UNDER_REVIEW_AMOUNT,
            ],
            [
                'order' => DevelopmentData::ORDER_AVAILABLE_EARNING,
                'book' => DevelopmentData::BOOK_WIRAUSAHA,
                'status' => EarningStatus::Available,
                'withdrawal' => null,
            ],
            [
                'order' => DevelopmentData::ORDER_SECOND_REVIEW,
                'book' => DevelopmentData::BOOK_LASKAR,
                'status' => EarningStatus::Available,
                'withdrawal' => null,
            ],
        ];
    }
}
