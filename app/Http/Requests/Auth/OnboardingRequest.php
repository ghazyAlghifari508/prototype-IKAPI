<?php

namespace App\Http\Requests\Auth;

use App\Enums\Gender;
use App\Support\AvatarPresets;
use App\Support\ReadingPreferences;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Buyer onboarding wizard (after registration): gender is required, reading preferences are optional so the
 * "Lewati" shortcut still completes onboarding.
 */
class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $list = fn (mixed $value): array => is_array($value)
            ? array_values(array_unique(array_filter($value, 'is_string')))
            : [];

        $this->merge([
            'categories' => $list($this->input('categories')),
            'styles' => $list($this->input('styles')),
            'avatar_preset' => is_string($this->input('avatar_preset')) && $this->input('avatar_preset') !== '' ? $this->input('avatar_preset') : null,
            'duration' => is_string($this->input('duration')) && $this->input('duration') !== '' ? $this->input('duration') : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', Rule::enum(Gender::class)],
            'avatar_preset' => ['nullable', 'string', Rule::in(AvatarPresets::keys())],
            'categories' => ['array', 'max:'.count(ReadingPreferences::CATEGORIES)],
            'categories.*' => ['string', Rule::in(ReadingPreferences::categoryKeys())],
            'styles' => ['array', 'max:'.count(ReadingPreferences::STYLES)],
            'styles.*' => ['string', Rule::in(ReadingPreferences::styleKeys())],
            'duration' => ['nullable', 'string', Rule::in(ReadingPreferences::durationKeys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gender.required' => 'Pilih jenis kelamin terlebih dahulu.',
            'gender.enum' => 'Pilihan jenis kelamin tidak valid.',
            'avatar_preset.in' => 'Avatar yang dipilih tidak dikenali. Muat ulang halaman lalu pilih lagi.',
            'categories.max' => 'Pilihan kategori melebihi batas.',
            'categories.*.in' => 'Ada kategori yang tidak dikenali. Muat ulang halaman lalu pilih lagi.',
            'styles.*.in' => 'Ada gaya bacaan yang tidak dikenali. Muat ulang halaman lalu pilih lagi.',
            'duration.in' => 'Pilihan durasi membaca tidak valid.',
        ];
    }
}
