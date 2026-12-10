<?php

namespace App\Http\Requests\Publisher;

/**
 * Same contract as the create form, but every field is optional so a client can patch one
 * attribute (for example a new cover) without resending the whole catalogue metadata.
 */
class UpdateBookRequest extends StoreBookRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach (['title', 'author_name', 'price'] as $required) {
            $rules[$required] = array_merge(['sometimes'], $rules[$required]);
        }

        $rules['discount_percent'] = ['sometimes', 'nullable', 'integer', 'between:0,100'];
        $rules['category_ids'] = ['sometimes', 'nullable', 'array'];

        return $rules;
    }
}
