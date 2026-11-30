<?php

namespace App\Http\Requests\Checkout;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class PreviewCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'selected_book_ids' => ['nullable', 'array'],
            'selected_book_ids.*' => ['integer', 'min:1'],
        ];
    }
}
