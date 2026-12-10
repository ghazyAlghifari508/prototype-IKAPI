<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Administrator "Kelola Pencairan Dana" page. Payout requests are read from the `withdrawals`
 * table (bank details included) together with the earnings reserved for each request, so the
 * queue, drawer and proof preview reflect real publisher requests instead of prototype rows.
 */
class PayoutPageController extends Controller
{
    public function index(): View
    {
        $withdrawals = Withdrawal::query()
            ->with(['publisherProfile', 'earnings'])
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get();

        $payouts = $withdrawals->map(function (Withdrawal $withdrawal): array {
            $requestedAt = CarbonImmutable::parse((string) $withdrawal->requested_at)->timezone('Asia/Jakarta');
            $requestedAt->locale('id');

            $profile = $withdrawal->publisherProfile;
            $amount = (int) $withdrawal->amount;
            $gross = (int) $withdrawal->earnings->sum('gross_amount');
            $account = (string) $withdrawal->bank_account_number;

            $royalty = $gross > 0 ? [
                'gross' => $gross,
                'previous' => 0,
                'requested' => $amount,
                'remaining' => max(0, $gross - $amount),
            ] : null;

            return [
                'id' => 'WD-'.str_pad((string) $withdrawal->id, 4, '0', STR_PAD_LEFT),
                'withdrawalId' => (int) $withdrawal->id,
                'publisher' => (string) ($profile->publisher_name ?? ''),
                'member' => (string) ($profile->ikapi_member_number ?? ''),
                'bank' => (string) $withdrawal->bank_name,
                'account' => $this->maskAccount($account),
                'accountFull' => $account,
                'holder' => (string) $withdrawal->bank_account_holder,
                'amount' => $amount,
                'status' => $this->statusLabel($withdrawal->status),
                'date' => $requestedAt->format('Y-m-d'),
                'dateText' => $requestedAt->translatedFormat('d M Y, H:i').' WIB',
                'reason' => (string) ($withdrawal->rejection_reason ?? ''),
                'proofName' => $withdrawal->proof_path === null ? '' : basename((string) $withdrawal->proof_path),
                'proofUrl' => $withdrawal->proof_path === null
                    ? ''
                    : Storage::disk('public')->url((string) $withdrawal->proof_path),
                'royalty' => $royalty,
            ];
        })->values()->all();

        return view('admin.payouts', [
            'portal' => [
                'serverBacked' => true,
                'payouts' => $payouts,
                'endpoints' => [
                    'process' => route('admin.payouts.process', ['withdrawal' => '__ID__']),
                    'approve' => route('admin.payouts.approve', ['withdrawal' => '__ID__']),
                    'reject' => route('admin.payouts.reject', ['withdrawal' => '__ID__']),
                    'complete' => route('admin.payouts.complete', ['withdrawal' => '__ID__']),
                ],
            ],
        ]);
    }

    private function maskAccount(string $account): string
    {
        $account = trim($account);

        return $account === '' ? '' : '•••• '.Str::substr($account, -4);
    }

    /**
     * Maps the stored lifecycle onto the five labels this module renders.
     */
    private function statusLabel(WithdrawalStatus $status): string
    {
        return match ($status) {
            WithdrawalStatus::Requested => 'diajukan',
            WithdrawalStatus::UnderReview => 'proses',
            WithdrawalStatus::Approved => 'disetujui',
            WithdrawalStatus::Rejected => 'ditolak',
            WithdrawalStatus::Completed => 'selesai',
        };
    }
}
