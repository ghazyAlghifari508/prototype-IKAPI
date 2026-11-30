<?php

namespace App\Http\Controllers\Publisher\Concerns;

use App\Support\Fixtures;

/**
 * The publisher portal screens share one fixture payload with the prototype (publisher.json). It is a
 * page-rendering contract, not business data: the finance numbers inside it are demo values and must be
 * replaced by real queries when Dimas implements each screen.
 */
trait ProvidesPublisherPageData
{
    /**
     * @return array<string, mixed>
     */
    protected function pageData(): array
    {
        $publisher = Fixtures::get('publisher');

        return [
            'publisher' => $publisher,
            'profile' => $publisher['SAVED_PROFILE'],
        ];
    }
}
