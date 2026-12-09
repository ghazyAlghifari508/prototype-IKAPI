<?php

namespace App\Http\Requests\Cart;

use App\Support\Cart\CartOperations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * C-07 add-to-cart input. Only the book identity (and an optional quantity) comes from the browser;
 * buyer identity, price and availability are always resolved server-side.
 */
class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication / role / active state are enforced by route middleware (B7).
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'min:1'],
            // E-book licenses are single-copy (D-22): anything but 1 is rejected, not silently clamped.
            'quantity' => ['sometimes', 'integer', 'in:'.CartOperations::E_BOOK_QUANTITY],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'book_id.required' => 'Buku tidak valid.',
            'book_id.integer' => 'Buku tidak valid.',
            'book_id.min' => 'Buku tidak valid.',
            'quantity.integer' => 'Jumlah tidak valid.',
            'quantity.in' => 'E-book hanya dapat dibeli satu lisensi per judul.',
        ];
    }
}
