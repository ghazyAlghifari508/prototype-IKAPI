<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Public catalog listing. Same URL (`/katalog`), route name (`books.index`) and view contract.
 * Owner: Vayola.
 */
class CatalogController extends Controller
{
    public function index(): View
    {
        return view('buyer.catalog.index', [
            'catalog' => Fixtures::catalog(),
        ]);
    }
}
