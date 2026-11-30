<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Legacy `/penerbit/masuk` and `/penerbit/daftar` aliases. The prototype routes both to the single
 * unified auth form with a publisher role context; the redirect target and query string are unchanged.
 * Owner: Fadli (publisher portal shell: Dimas).
 */
class PublisherAuthAliasController extends Controller
{
    public function login(): RedirectResponse
    {
        return redirect()->route('login', ['role' => 'publisher']);
    }

    public function register(): RedirectResponse
    {
        return redirect()->route('register', ['role' => 'publisher']);
    }
}
