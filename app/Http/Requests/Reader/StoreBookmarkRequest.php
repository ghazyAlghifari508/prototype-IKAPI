<?php

namespace App\Http\Requests\Reader;

use App\Support\Reader\ReadingState;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * C-14 bookmark input (UC-19): a page position and an optional short label.
 */
class StoreBookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication / active state by route middleware; entitlement by ReaderAccess.
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'position' => ['required', 'string', ReadingState::POSITION_RULE],
            'label' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'position.required' => 'Halaman penanda wajib diisi.',
            'position.regex' => 'Halaman penanda tidak valid.',
            'label.max' => 'Label penanda maksimal 100 karakter.',
        ];
    }
}
