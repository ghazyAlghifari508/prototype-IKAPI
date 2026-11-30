<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Administrator sign-in page. The submit goes through the shared B6 `POST /masuk` endpoint with
 * `portal=admin`; this page only renders the form (no separate auth framework). Owner: Devina.
 */
class AuthPageController extends Controller
{
    public function show(): View
    {
        return view('admin.login');
    }
}
