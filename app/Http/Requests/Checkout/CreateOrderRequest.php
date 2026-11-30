<?php

namespace App\Http\Requests\Checkout;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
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
            'quote_id' => ['required', 'string', 'max:64'],
            'idempotency_key' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'selected_book_ids' => ['nullable', 'array'],
            'selected_book_ids.*' => ['integer', 'min:1'],
        ];
    }
}
