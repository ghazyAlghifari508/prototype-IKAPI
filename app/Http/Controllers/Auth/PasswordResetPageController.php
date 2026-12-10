<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET forgot-password page. Sending the link is Auth\ForgotPasswordController, choosing the new password is
 * Auth\ResetPasswordController.
 * Owner: Fadli.
 */
class PasswordResetPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.forgot-password');
    }
}
