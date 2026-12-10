<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EarningStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\PublisherEarning;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Administrator review of publisher payout requests (`/admin/pencairan`).
 *
 * Every decision is a real database transition executed in one transaction: the withdrawal row
 * moves through requested → under_review → approved → completed (or rejected), the earnings
 * reserved for the request are released or settled, one status-history row is written and one
 * audit row records who decided what. Invalid transitions answer 409; the row is never flipped
 * optimistically.
 */
class WithdrawalReviewController extends Controller
{
    private const PROOF_DISK = 'public';

    private const PROOF_DIRECTORY = 'payout-proofs';

    public function __construct(private readonly AdminAudit $audit) {}

    public function process(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $admin = $this->admin($request);

        $withdrawal = DB::transaction(function () use ($withdrawal, $admin): Withdrawal {
            $fresh = $this->lock($withdrawal->id);
            $this->guard($fresh, [WithdrawalStatus::Requested], 'Pengajuan ini sudah ditinjau.');

            $fresh->forceFill(['status' => WithdrawalStatus::UnderReview])->save();

            $this->record($fresh, $admin, WithdrawalStatus::Requested, WithdrawalStatus::UnderReview, 'withdrawal.processed');

            return $fresh;
        });

        return $this->respond($withdrawal, 'Pengajuan pencairan '.$this->label($withdrawal).' sedang diproses.');
    }

    public function approve(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $admin = $this->admin($request);

        $withdrawal = DB::transaction(function () use ($withdrawal, $admin): Withdrawal {
            $fresh = $this->lock($withdrawal->id);
            $this->guard(
                $fresh,
                [WithdrawalStatus::Requested, WithdrawalStatus::UnderReview],
                'Pengajuan ini sudah diproses.',
            );

            $from = $fresh->status;

            $fresh->forceFill([
                'status' => WithdrawalStatus::Approved,
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $this->record($fresh, $admin, $from, WithdrawalStatus::Approved, 'withdrawal.approved');

            return $fresh;
        });

        return $this->respond($withdrawal, 'Pengajuan pencairan '.$this->label($withdrawal).' disetujui.');
    }

    public function reject(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $admin = $this->admin($request);

        /** @var array{reason: string} $data */
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $withdrawal = DB::transaction(function () use ($withdrawal, $admin, $data): Withdrawal {
            $fresh = $this->lock($withdrawal->id);
            $this->guard(
                $fresh,
                [WithdrawalStatus::Requested, WithdrawalStatus::UnderReview, WithdrawalStatus::Approved],
                'Pengajuan ini sudah final dan tidak dapat ditolak.',
            );

            $from = $fresh->status;

            $fresh->forceFill([
                'status' => WithdrawalStatus::Rejected,
                'rejection_reason' => $data['reason'],
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            /* Releasing the reservation returns the publisher's balance to Available. */
            $released = PublisherEarning::query()
                ->where('withdrawal_id', $fresh->id)
                ->update([
                    'status' => EarningStatus::Available->value,
                    'withdrawal_id' => null,
                ]);

            $this->record($fresh, $admin, $from, WithdrawalStatus::Rejected, 'withdrawal.rejected', $data['reason'], [
                'released_earnings' => $released,
            ]);

            return $fresh;
        });

        return $this->respond($withdrawal, 'Pengajuan pencairan '.$this->label($withdrawal).' ditolak.');
    }

    public function complete(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $admin = $this->admin($request);

        $request->validate([
            'proof' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $withdrawal = DB::transaction(function () use ($withdrawal, $request, $admin): Withdrawal {
            $fresh = $this->lock($withdrawal->id);
            $this->guard(
                $fresh,
                [WithdrawalStatus::Approved],
                'Pencairan hanya dapat diselesaikan setelah pengajuan disetujui.',
            );

            $settled = PublisherEarning::query()->where('withdrawal_id', $fresh->id)->count();

            if ($settled === 0) {
                abort(409, 'Pengajuan ini tidak memiliki royalti tertaut yang dapat dicairkan.');
            }

            $proofPath = $fresh->proof_path;
            $file = $request->file('proof');

            if ($file !== null) {
                $stored = $file->store(self::PROOF_DIRECTORY, self::PROOF_DISK);

                if (! is_string($stored)) {
                    throw ValidationException::withMessages([
                        'proof' => 'Bukti transfer gagal disimpan.',
                    ]);
                }

                $proofPath = $stored;
            }

            $fresh->forceFill([
                'status' => WithdrawalStatus::Completed,
                'completed_at' => now(),
                'proof_path' => $proofPath,
            ])->save();

            /* Settlement keeps withdrawal_id so the payout trail stays auditable. */
            PublisherEarning::query()
                ->where('withdrawal_id', $fresh->id)
                ->update(['status' => EarningStatus::Withdrawn->value]);

            $this->record($fresh, $admin, WithdrawalStatus::Approved, WithdrawalStatus::Completed, 'withdrawal.completed', null, [
                'proof_path' => $proofPath,
                'settled_earnings' => $settled,
            ]);

            return $fresh;
        });

        return $this->respond($withdrawal, 'Pencairan '.$this->label($withdrawal).' ditandai selesai.');
    }

    /**
     * Fresh row under a row lock, so a concurrent admin cannot apply two decisions at once.
     */
    private function lock(int $id): Withdrawal
    {
        /** @var Withdrawal $withdrawal */
        $withdrawal = Withdrawal::query()->lockForUpdate()->findOrFail($id);

        return $withdrawal;
    }

    /**
     * @param  list<WithdrawalStatus>  $allowed
     */
    private function guard(Withdrawal $withdrawal, array $allowed, string $message): void
    {
        abort_unless(in_array($withdrawal->status, $allowed, true), 409, $message);
    }

    /**
     * One history row for the publisher timeline and one audit row for the administrator trail.
     *
     * @param  array<string, mixed>  $meta
     */
    private function record(
        Withdrawal $withdrawal,
        User $admin,
        WithdrawalStatus $from,
        WithdrawalStatus $to,
        string $action,
        ?string $reason = null,
        array $meta = [],
    ): void {
        WithdrawalStatusHistory::query()->create([
            'withdrawal_id' => $withdrawal->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'actor_user_id' => $admin->id,
            'reason' => $reason,
        ]);

        $this->audit->record($admin, $action, 'withdrawal', (int) $withdrawal->id, array_merge([
            'amount' => (int) $withdrawal->amount,
            'from_status' => $from->value,
            'to_status' => $to->value,
        ], $meta));
    }

    private function respond(Withdrawal $withdrawal, string $message): JsonResponse
    {
        $data = [
            'id' => (int) $withdrawal->id,
            'status' => $withdrawal->status->value,
        ];

        if ($withdrawal->proof_path !== null) {
            $data['proofName'] = basename((string) $withdrawal->proof_path);
            $data['proofUrl'] = Storage::disk(self::PROOF_DISK)->url((string) $withdrawal->proof_path);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['withdrawal' => $data],
        ]);
    }

    private function label(Withdrawal $withdrawal): string
    {
        return 'WD-'.str_pad((string) $withdrawal->id, 4, '0', STR_PAD_LEFT);
    }

    private function admin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();

        return $admin;
    }
}
