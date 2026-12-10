<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Http\Requests\Auth\PhoneNumber;
use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Publisher portal "Pengaturan Profil" (view: publisher.settings).
 *
 * The page renders the publisher profile row of the authenticated account plus its payout bank
 * accounts (the same payload shape the BankAccountController returns). Only the publisher's own
 * editable identity fields can be updated: status, slug, approved_at and the account role/slug
 * can never be set from the request.
 */
class ProfileSettingsPageController extends Controller
{
    use ResolvesPublisherProfile;

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);

        return view('publisher.settings', [
            'portal' => [
                'serverBacked' => true,
                'profile' => $this->presentProfile($profile, $this->email($request)),
                'accounts' => $this->bankAccounts($profile),
                'endpoints' => [
                    'update' => route('publisher.settings.update'),
                    'bankStore' => route('publisher.bank-accounts.store'),
                    'bankUpdate' => route('publisher.bank-accounts.update', ['bankAccount' => '__ID__']),
                ],
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        $input = $request->all();
        /* The member number is read-only in the portal: absent means "keep the stored value". */
        $hasMemberNumber = array_key_exists('ikapi_member_number', $input);

        $normalized = [
            'publisher_name' => $this->clean($input['publisher_name'] ?? null),
            'pic_name' => $this->clean($input['pic_name'] ?? null),
            'address' => $this->clean($input['address'] ?? null),
            'phone' => PhoneNumber::normalize($input['phone'] ?? null),
        ];

        if ($hasMemberNumber) {
            $normalized['ikapi_member_number'] = $this->cleanCode($input['ikapi_member_number']);
        }

        $request->merge($normalized);

        $validated = $request->validate([
            'publisher_name' => ['required', 'string', 'max:255'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', PhoneNumber::rule()],
            'address' => ['required', 'string', 'max:500'],
            'ikapi_member_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('publisher_profiles', 'ikapi_member_number')->ignore($profile->id),
            ],
        ], [
            'publisher_name.required' => 'Nama penerbit wajib diisi.',
            'publisher_name.max' => 'Nama penerbit maksimal 255 karakter.',
            'pic_name.required' => 'Nama penanggung jawab wajib diisi.',
            'pic_name.max' => 'Nama penanggung jawab maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon kantor wajib diisi.',
            'phone.regex' => PhoneNumber::MESSAGE,
            'address.required' => 'Alamat kantor wajib diisi.',
            'address.max' => 'Alamat kantor maksimal 500 karakter.',
            'ikapi_member_number.max' => 'Nomor anggota IKAPI maksimal 50 karakter.',
            'ikapi_member_number.unique' => 'Nomor anggota IKAPI ini sudah digunakan penerbit lain.',
        ]);

        $attributes = [
            'publisher_name' => $validated['publisher_name'],
            'pic_name' => $validated['pic_name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
        ];

        if ($hasMemberNumber) {
            $attributes['ikapi_member_number'] = $validated['ikapi_member_number'] ?? null;
        }

        $profile->fill($attributes)->save();

        return response()->json([
            'ok' => true,
            'message' => 'Informasi penerbit tersimpan.',
            'data' => [
                'profile' => $this->presentProfile($profile->refresh(), $this->email($request)),
            ],
        ]);
    }

    /**
     * @return array{name: string, pic: string, phone: string, address: string, member: string, email: string}
     */
    private function presentProfile(PublisherProfile $profile, string $email): array
    {
        return [
            'name' => (string) $profile->publisher_name,
            'pic' => (string) ($profile->pic_name ?? ''),
            'phone' => (string) ($profile->phone ?? ''),
            'address' => (string) ($profile->address ?? ''),
            'member' => (string) ($profile->ikapi_member_number ?? ''),
            'email' => $email,
        ];
    }

    /**
     * Payout accounts of the profile, in the shape the BankAccountController returns.
     *
     * @return array<int, array{id: int, bank: string, bank_name: string, number: string, holder: string, is_primary: bool}>
     */
    private function bankAccounts(PublisherProfile $profile): array
    {
        return $profile->bankAccounts()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->map(function (PublisherBankAccount $account): array {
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

    private function email(Request $request): string
    {
        return (string) ($request->user()->email ?? '');
    }

    private function clean(mixed $value): mixed
    {
        return is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : $value;
    }

    private function cleanCode(mixed $value): mixed
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
