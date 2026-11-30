<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET email-verification notice. Same middleware as before (none) so guest links keep working.
 * Owner: Fadli.
 */
class EmailVerificationPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.verify-email');
    }
}
