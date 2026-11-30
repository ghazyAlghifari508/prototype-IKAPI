<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET login page. The submit endpoint is the real B6 `Auth\LoginController@store`.
 * Owner: Fadli.
 */
class LoginPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.login');
    }
}
