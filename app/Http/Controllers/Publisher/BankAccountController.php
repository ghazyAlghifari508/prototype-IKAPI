<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Payout bank accounts of the authenticated publisher (portal: Keuangan / Pengaturan).
 *
 * Only the owning publisher can read its accounts; every write is scoped to the owned profile,
 * and exactly one account stays primary per profile. Account numbers and holders are encrypted
 * casts, so they are decrypted only for this owner-facing response.
 */
class BankAccountController extends Controller
{
    use ResolvesPublisherProfile;

    public function store(Request $request): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        $data = $this->validated($request);

        $account = DB::transaction(function () use ($profile, $data): PublisherBankAccount {
            $isPrimary = ($data['is_primary'] ?? false) || ! $profile->bankAccounts()->exists();

            if ($isPrimary) {
                $profile->bankAccounts()->update(['is_primary' => false]);
            }

            return $profile->bankAccounts()->create([
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'is_primary' => $isPrimary,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Rekening bank disimpan.',
            'data' => [
                'account' => $this->present($account),
                'accounts' => $this->accounts($profile),
            ],
        ]);
    }

    public function update(Request $request, PublisherBankAccount $bankAccount): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless($bankAccount->publisher_profile_id === $profile->id, 403);

        $data = $this->validated($request);

        DB::transaction(function () use ($profile, $bankAccount, $data): void {
            $isPrimary = $data['is_primary'] ?? $bankAccount->is_primary;

            if ($isPrimary) {
                $profile->bankAccounts()->update(['is_primary' => false]);
            }

            $bankAccount->fill([
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'is_primary' => (bool) $isPrimary,
            ])->save();
        });

        return response()->json([
            'ok' => true,
            'message' => 'Rekening bank diperbarui.',
            'data' => [
                'account' => $this->present($bankAccount->refresh()),
                'accounts' => $this->accounts($profile),
            ],
        ]);
    }

    public function destroy(Request $request, PublisherBankAccount $bankAccount): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless($bankAccount->publisher_profile_id === $profile->id, 403);

        DB::transaction(function () use ($profile, $bankAccount): void {
            $wasPrimary = $bankAccount->is_primary;
            $bankAccount->delete();

            if ($wasPrimary && ! $profile->bankAccounts()->where('is_primary', true)->exists()) {
                $profile->bankAccounts()->orderBy('id')->limit(1)->update(['is_primary' => true]);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Rekening bank dihapus.',
            'data' => ['accounts' => $this->accounts($profile)],
        ]);
    }

    /**
     * @return array{bank_name: string, account_number: string, account_holder: string, is_primary?: bool}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:100'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * @return array{id: int, bank: string, bank_name: string, number: string, holder: string, is_primary: bool}
     */
    private function present(PublisherBankAccount $account): array
    {
        $account->makeVisible(['account_number', 'account_holder']);

        return [
            'id' => $account->id,
            'bank' => $account->bank_name,
            'bank_name' => $account->bank_name,
            'number' => $account->account_number,
            'holder' => $account->account_holder,
            'is_primary' => (bool) $account->is_primary,
        ];
    }

    /**
     * @return array<int, array{id: int, bank: string, bank_name: string, number: string, holder: string, is_primary: bool}>
     */
    private function accounts(PublisherProfile $profile): array
    {
        return $profile->bankAccounts()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->map(fn (PublisherBankAccount $account): array => $this->present($account))
            ->all();
    }
}
