<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Support\Fixtures;

/**
 * The administrator portal screens share the admin.json fixture payload. Demo rows only: each screen
 * replaces it with real queries when its owner (Devina/Lydia) implements that operation.
 */
trait ProvidesAdminPageData
{
    /**
     * @return array<string, mixed>
     */
    protected function pageData(): array
    {
        return [
            'admin' => Fixtures::get('admin'),
        ];
    }
}
