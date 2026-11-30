<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET registration page. The registration submit workflow is not implemented in B9.
 * Owner: Fadli.
 */
class RegisterPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.register');
    }
}
