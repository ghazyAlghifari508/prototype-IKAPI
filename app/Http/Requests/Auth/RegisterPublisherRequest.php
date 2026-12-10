<?php

namespace App\Http\Requests\Auth;

use App\Models\IkapiMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Publisher application (UC-28).
 *
 * The IKAPI member number must exist (and be active) in the member registry and must not already belong to
 * another publisher profile. Role, account status and approval status are assigned by the controller and are
 * never read from the request.
 */
class RegisterPublisherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (mixed $value): mixed => is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : $value;

        $this->merge([
            'publisher_name' => $clean($this->input('publisher_name')),
            'ikapi_member_number' => is_string($this->input('ikapi_member_number'))
                ? mb_strtoupper(trim(preg_replace('/\s+/u', '', $this->input('ikapi_member_number')) ?? ''))
                : $this->input('ikapi_member_number'),
            'address' => $clean($this->input('address')),
            'pic_name' => $clean($this->input('pic_name')),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'terms' => $this->boolean('terms'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'publisher_name' => ['required', 'string', 'min:3', 'max:255'],
            'ikapi_member_number' => [
                'required',
                'string',
                'max:50',
                Rule::exists('ikapi_members', 'member_number')->where('status', IkapiMember::STATUS_ACTIVE),
                Rule::unique('publisher_profiles', 'ikapi_member_number'),
            ],
            'address' => ['required', 'string', 'min:10', 'max:1000'],
            'pic_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', PhoneNumber::rule()],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers(), 'max:1024'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'publisher_name.required' => 'Nama penerbit wajib diisi.',
            'publisher_name.min' => 'Nama penerbit minimal 3 karakter.',
            'publisher_name.max' => 'Nama penerbit maksimal 255 karakter.',
            'ikapi_member_number.required' => 'Nomor anggota IKAPI wajib diisi.',
            'ikapi_member_number.exists' => 'Nomor anggota IKAPI tidak ditemukan di data keanggotaan. Pilih dari daftar saran.',
            'ikapi_member_number.unique' => 'Nomor anggota IKAPI ini sudah digunakan pada pendaftaran penerbit lain.',
            'address.required' => 'Alamat penerbit wajib diisi.',
            'address.min' => 'Alamat penerbit terlalu singkat. Tulis alamat lengkap dengan kota dan kode pos.',
            'address.max' => 'Alamat penerbit maksimal 1000 karakter.',
            'pic_name.required' => 'Nama penanggung jawab wajib diisi.',
            'pic_name.min' => 'Nama penanggung jawab minimal 2 karakter.',
            'email.required' => 'Email kantor / redaksi wajib diisi.',
            'email.email' => 'Masukkan format email yang benar.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email kantor sudah terdaftar. Gunakan email lain atau masuk dengan akun yang ada.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => PhoneNumber::MESSAGE,
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
            'terms.accepted' => 'Persetujuan ketentuan wajib dicentang.',
        ];
    }
}
