<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Buyer profile and account settings pages. View contracts unchanged; the profile update workflow
 * belongs to Fadli (B3 C-02).
 */
class ProfilePageController extends Controller
{
    public function show(): View
    {
        return view('buyer.account.profile');
    }

    public function settings(): View
    {
        return view('buyer.account.settings');
    }
}
