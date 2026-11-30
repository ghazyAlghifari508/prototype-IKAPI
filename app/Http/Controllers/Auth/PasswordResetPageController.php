<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET forgot-password page. The reset workflow is not implemented in B9.
 * Owner: Fadli.
 */
class PasswordResetPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.forgot-password');
    }
}
