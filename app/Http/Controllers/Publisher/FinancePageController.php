<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\EarningStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\PublisherBankAccount;
use App\Models\PublisherEarning;
use App\Models\PublisherProfile;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Publisher portal "Pendapatan & Pencairan" (view: publisher.finance).
 *
 * Balances are aggregations over publisher_earnings (there is no mutable balance column);
 * a withdrawal request reserves the oldest available earnings inside one transaction and
 * records its status history. Every query and mutation is scoped to the authenticated
 * publisher profile, and ids/amounts/status never come from the browser.
 */
class FinancePageController extends Controller
{
    use ResolvesPublisherProfile;

    private const MIN_WITHDRAWAL = 100000;

    private const VERIFY_THRESHOLD = 5000000;

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);

        return view('publisher.finance', ['portal' => $this->portal($profile)]);
    }

    public function requestWithdrawal(Request $request): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.self::MIN_WITHDRAWAL],
            'bank_account_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $profile->bankAccounts()->exists()) {
            return $this->failure('bank_account_required', 'Rekening bank belum terdaftar. Tambahkan rekening pada Pengaturan Profil sebelum mengajukan pencairan.', 422);
        }

        $account = $profile->bankAccounts()->whereKey($data['bank_account_id'])->first();

        if ($account === null) {
            return $this->failure('forbidden', 'Rekening tujuan bukan milik profil ini.', 403);
        }

        $amount = (int) $data['amount'];
        $actorId = $request->user()?->id;

        $withdrawal = DB::transaction(function () use ($profile, $account, $amount, $actorId, $data): ?Withdrawal {
            /** @var Collection<int, PublisherEarning> $earnings */
            $earnings = PublisherEarning::query()
                ->forPublisher($profile->id)
                ->where('status', EarningStatus::Available)
                ->orderBy('available_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /* Re-check against the locked rows: a parallel request may have reserved them. */
            if ($amount > (int) $earnings->sum('net_amount')) {
                return null;
            }

            $withdrawal = new Withdrawal;
            $withdrawal->publisher_profile_id = $profile->id;
            $withdrawal->amount = max(0, (int) $amount);
            $withdrawal->status = WithdrawalStatus::Requested;
            $withdrawal->bank_name = $account->bank_name;
            $withdrawal->bank_account_number = $account->account_number;
            $withdrawal->bank_account_holder = $account->account_holder;
            $withdrawal->requested_at = now();
            $withdrawal->save();

            $remaining = $amount;

            foreach ($earnings as $earning) {
                if ($remaining <= 0) {
                    break;
                }

                $earning->status = EarningStatus::Reserved;
                $earning->withdrawal_id = $withdrawal->id;
                $earning->save();

                $remaining -= $earning->net_amount;
            }

            WithdrawalStatusHistory::query()->create([
                'withdrawal_id' => $withdrawal->id,
                'from_status' => null,
                'to_status' => WithdrawalStatus::Requested,
                'actor_user_id' => $actorId,
                'reason' => $data['note'] ?? null,
            ]);

            return $withdrawal;
        });

        if ($withdrawal === null) {
            return $this->failure(
                'insufficient_balance',
                'Nominal melebihi saldo tersedia ('.$this->rupiah($this->balances($profile->id)['available']).').',
                409,
            );
        }

        $withdrawal->load('histories');

        return response()->json([
            'ok' => true,
            'message' => 'Pengajuan pencairan '.$this->rupiah($amount).' diterima.',
            'data' => [
                'withdrawal' => $this->withdrawalRow($withdrawal),
                'withdrawals' => $this->withdrawalRows($profile->id),
                'balances' => $this->balances($profile->id),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function portal(PublisherProfile $profile): array
    {
        return [
            'serverBacked' => true,
            'minWithdrawal' => self::MIN_WITHDRAWAL,
            'verifyThreshold' => self::VERIFY_THRESHOLD,
            'balances' => $this->balances($profile->id),
            'earnings' => $this->earningRows($profile->id),
            'withdrawals' => $this->withdrawalRows($profile->id),
            'bankAccounts' => $this->bankAccountRows($profile),
            'endpoints' => [
                'store' => route('publisher.payouts.store'),
            ],
        ];
    }

    /**
     * @return array{net: int, available: int, pending: int, reserved: int, withdrawn: int}
     */
    private function balances(int $publisherId): array
    {
        $sums = PublisherEarning::query()
            ->forPublisher($publisherId)
            ->selectRaw('status, SUM(net_amount) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $value = static fn (EarningStatus $status): int => (int) ($sums[$status->value] ?? 0);

        $available = $value(EarningStatus::Available);
        $pending = $value(EarningStatus::Pending);
        $reserved = $value(EarningStatus::Reserved);
        $withdrawn = $value(EarningStatus::Withdrawn);

        return [
            /* Accumulated net revenue: reversed earnings are not revenue. */
            'net' => $available + $pending + $reserved + $withdrawn,
            'available' => $available,
            'pending' => $pending,
            'reserved' => $reserved,
            'withdrawn' => $withdrawn,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function earningRows(int $publisherId): array
    {
        return PublisherEarning::query()
            ->forPublisher($publisherId)
            ->with('orderItem.order')
            ->orderByDesc('id')
            ->get()
            ->map(static function (PublisherEarning $earning): array {
                $item = $earning->orderItem;
                $reference = $item?->order?->reference;

                return [
                    'id' => (int) $earning->id,
                    'order_item_id' => (int) $earning->order_item_id,
                    'reference' => (string) ($reference ?? 'ITEM-'.$earning->order_item_id),
                    'book_title' => (string) ($item->book_title ?? ''),
                    'gross' => (int) $earning->gross_amount,
                    'fee' => (int) $earning->platform_fee_amount,
                    'net' => (int) $earning->net_amount,
                    'status' => $earning->status->value,
                    'available_at' => self::iso($earning->available_at),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function withdrawalRows(int $publisherId): array
    {
        return Withdrawal::query()
            ->forPublisher($publisherId)
            ->with('histories')
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Withdrawal $withdrawal): array => $this->withdrawalRow($withdrawal))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function withdrawalRow(Withdrawal $withdrawal): array
    {
        return [
            'id' => (int) $withdrawal->id,
            'number' => 'WDR-'.$withdrawal->id,
            'amount' => (int) $withdrawal->amount,
            'status' => $withdrawal->status->value,
            'bank_name' => (string) $withdrawal->bank_name,
            'holder' => (string) $withdrawal->bank_account_holder,
            'masked' => self::mask((string) $withdrawal->bank_account_number),
            'date' => self::localDate($withdrawal->requested_at),
            'requested_at' => self::iso($withdrawal->requested_at),
            'reviewed_at' => self::iso($withdrawal->reviewed_at),
            'rejection_reason' => $withdrawal->rejection_reason,
            'completed_at' => self::iso($withdrawal->completed_at),
            'histories' => $withdrawal->histories
                ->sortBy('created_at')
                ->map(static fn (WithdrawalStatusHistory $history): array => [
                    'from_status' => self::enumValue($history->from_status),
                    'to_status' => self::enumValue($history->to_status),
                    'reason' => $history->reason,
                    'created_at' => self::iso($history->created_at),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Same shape as BankAccountController: the owning publisher sees its own accounts.
     *
     * @return array<int, array{id: int, bank: string, bank_name: string, number: string, holder: string, is_primary: bool}>
     */
    private function bankAccountRows(PublisherProfile $profile): array
    {
        return $profile->bankAccounts()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->map(static function (PublisherBankAccount $account): array {
                $account->makeVisible(['account_number', 'account_holder']);

                return [
                    'id' => (int) $account->id,
                    'bank' => (string) $account->bank_name,
                    'bank_name' => (string) $account->bank_name,
                    'number' => (string) $account->account_number,
                    'holder' => (string) $account->account_holder,
                    'is_primary' => (bool) $account->is_primary,
                ];
            })
            ->all();
    }

    private function failure(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => $code,
            'message' => $message,
        ], $status);
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private static function mask(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';
        $last = substr($digits, -4);

        return $last === '' ? '—' : '•••• '.$last;
    }

    private static function enumValue(mixed $status): ?string
    {
        if ($status === null) {
            return null;
        }

        return $status instanceof WithdrawalStatus ? $status->value : (string) $status;
    }

    private static function localDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->timezone('Asia/Jakarta')->format('Y-m-d');
    }

    private static function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->timezone('Asia/Jakarta')->toIso8601String();
    }
}
