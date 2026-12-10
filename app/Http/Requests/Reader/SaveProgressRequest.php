<?php

namespace App\Http\Requests\Reader;

use App\Support\Reader\ReadingState;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * C-14 reading progress input. The buyer and the book come from the session and the route (after the
 * entitlement check); the browser only reports where it is.
 */
class SaveProgressRequest extends FormRequest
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
            'progress_percent' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'position.required' => 'Posisi baca wajib diisi.',
            'position.regex' => 'Posisi baca tidak valid.',
            'progress_percent.required' => 'Persentase baca wajib diisi.',
            'progress_percent.integer' => 'Persentase baca tidak valid.',
            'progress_percent.between' => 'Persentase baca harus antara 0 dan 100.',
        ];
    }
}
