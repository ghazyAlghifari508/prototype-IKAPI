<?php

namespace App\Http\Requests\Reviews;

use App\Support\Reviews\ReviewOperations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * C-19 review input (create and edit). Only the rating and the text come from the browser; the book,
 * the author, the order item and the moderation status are decided server-side.
 */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication / active state by route middleware; entitlement and ownership in the controller.
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.ReviewOperations::COMMENT_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Beri penilaian 1 sampai 5 bintang.',
            'rating.integer' => 'Penilaian tidak valid.',
            'rating.between' => 'Penilaian harus antara 1 dan 5 bintang.',
            'comment.string' => 'Ulasan tidak valid.',
            'comment.max' => 'Ulasan maksimal '.ReviewOperations::COMMENT_MAX_LENGTH.' karakter.',
        ];
    }
}
