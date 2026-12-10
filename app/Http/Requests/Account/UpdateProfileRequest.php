<?php

namespace App\Http\Requests\Account;

use App\Enums\Gender;
use App\Http\Requests\Auth\PhoneNumber;
use App\Models\Region;
use App\Support\AvatarPresets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Buyer profile update (UC-03). Only the authenticated owner's own profile is ever touched: the controller
 * resolves it from the session, never from request input. Role, status and email are not accepted here.
 *
 * Address follows the Shopee pattern: Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan are codes validated against
 * the regions table (including parent/child consistency), plus a free-text detail.
 */
class UpdateProfileRequest extends FormRequest
{
    public const AVATAR_MAX_KB = 2048;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $text = fn (mixed $value): mixed => is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : $value;
        $code = fn (mixed $value): mixed => is_string($value) && trim($value) !== '' ? trim($value) : null;

        $detail = $this->input('address_detail');

        $this->merge([
            'name' => $text($this->input('name')),
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'gender' => $code($this->input('gender')),
            'birth_date' => $code($this->input('birth_date')),
            'postal_code' => $code($this->input('postal_code')),
            'regency_code' => $code($this->input('regency_code')),
            'district_code' => $code($this->input('district_code')),
            'village_code' => $code($this->input('village_code')),
            'address_detail' => is_string($detail) && trim($detail) !== '' ? trim($detail) : null,
            'avatar_preset' => $code($this->input('avatar_preset')),
            'remove_avatar' => $this->boolean('remove_avatar'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', PhoneNumber::rule()],
            'gender' => ['nullable', 'string', Rule::enum(Gender::class)],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{5}$/'],
            'regency_code' => ['nullable', 'string', 'max:15', 'required_with:district_code,village_code,postal_code,address_detail'],
            'district_code' => ['nullable', 'string', 'max:15', 'required_with:regency_code,village_code,postal_code,address_detail'],
            'village_code' => ['nullable', 'string', 'max:15', 'required_with:regency_code,district_code,postal_code,address_detail'],
            'address_detail' => ['nullable', 'string', 'min:5', 'max:500', 'required_with:regency_code,district_code,village_code,postal_code'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::AVATAR_MAX_KB],
            'avatar_preset' => ['nullable', 'string', Rule::in(AvatarPresets::keys())],
            'remove_avatar' => ['boolean'],
        ];
    }

    /**
     * Cross-field address check: each selected code must exist at the right level under its parent.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['regency_code', 'district_code', 'village_code', 'postal_code'])) {
                    return;
                }

                $regency = $this->input('regency_code');
                $district = $this->input('district_code');
                $village = $this->input('village_code');

                if ($regency === null && $district === null && $village === null) {
                    return;
                }

                if (! Region::query()->where('code', $regency)->where('level', Region::LEVEL_REGENCY)->exists()) {
                    $validator->errors()->add('regency_code', 'Kabupaten/Kota yang dipilih tidak valid.');

                    return;
                }

                if (! Region::query()->where('code', $district)->where('level', Region::LEVEL_DISTRICT)->where('parent_code', $regency)->exists()) {
                    $validator->errors()->add('district_code', 'Kecamatan yang dipilih tidak sesuai dengan Kabupaten/Kota.');

                    return;
                }

                if (! Region::query()->where('code', $village)->where('level', Region::LEVEL_VILLAGE)->where('parent_code', $district)->exists()) {
                    $validator->errors()->add('village_code', 'Desa/Kelurahan yang dipilih tidak sesuai dengan Kecamatan.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap tidak boleh kosong.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => PhoneNumber::MESSAGE,
            'gender.enum' => 'Pilihan jenis kelamin tidak valid.',
            'birth_date.date_format' => 'Format tanggal lahir tidak valid.',
            'birth_date.after_or_equal' => 'Tanggal lahir tidak valid.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 angka.',
            'regency_code.required_with' => 'Pilih Kabupaten/Kota.',
            'district_code.required_with' => 'Pilih Kecamatan.',
            'village_code.required_with' => 'Pilih Desa/Kelurahan.',
            'address_detail.required_with' => 'Detail alamat wajib diisi (nama jalan, nomor rumah, RT/RW, patokan).',
            'address_detail.min' => 'Detail alamat terlalu singkat. Tulis nama jalan, nomor rumah, RT/RW, atau patokan.',
            'address_detail.max' => 'Detail alamat maksimal 500 karakter.',
            'avatar_preset.in' => 'Avatar yang dipilih tidak dikenali. Muat ulang halaman lalu pilih lagi.',
            'avatar.image' => 'Berkas foto harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            'avatar.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB lalu coba lagi.',
        ];
    }
}
