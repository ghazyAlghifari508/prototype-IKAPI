<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Support\Fixtures;
use Illuminate\Contracts\View\View;

/**
 * Public beranda. Mechanical extraction from the former closure in routes/web.php (B3 §2):
 * same URL (`/`), same route name (`home`), same middleware (`web`) and same view data.
 *
 * Owner: Vayola. The data source is still the approved prototype fixture until the
 * catalog/database integration is implemented by its PIC.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        return view('buyer.home', [
            'home' => Fixtures::home(),
        ]);
    }
}
