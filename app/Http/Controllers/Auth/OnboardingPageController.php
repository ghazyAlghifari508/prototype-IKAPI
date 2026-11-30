<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * GET buyer onboarding wizard. Persistence is provisional and not implemented in B9.
 * Owner: Fadli.
 */
class OnboardingPageController extends Controller
{
    public function show(): View
    {
        return view('auth-demo.onboarding');
    }
}
