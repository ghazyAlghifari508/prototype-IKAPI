<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Personal library page. Entitlement queries belong to Devina (B3 C-13); the page stays
 * fixture/DOM-backed until that implementation lands.
 */
class LibraryPageController extends Controller
{
    public function index(): View
    {
        return view('buyer.library.index');
    }
}
