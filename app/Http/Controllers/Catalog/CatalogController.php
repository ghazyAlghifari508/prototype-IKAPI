<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Catalog\CatalogQuery;
use Illuminate\Contracts\View\View;

/**
 * Public catalog listing. Same URL (`/katalog`), route name (`books.index`) and view contract,
 * now backed by MySQL (published books only).
 */
class CatalogController extends Controller
{
    public function index(CatalogQuery $catalog): View
    {
        return view('buyer.catalog.index', [
            'catalog' => $catalog->build(),
        ]);
    }
}
