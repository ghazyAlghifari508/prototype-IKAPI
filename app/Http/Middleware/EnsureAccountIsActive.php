<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Re-checks account eligibility on every protected request (B7/D-15).
 *
 * Inactive/suspended accounts are logged out instead of relying on the login
 * check alone. This is the conservative technical decision: current sessions
 * stop working immediately, while historical records stay untouched.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->status === AccountStatus::Active) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(403, 'Akun tidak aktif.');
        }

        return redirect()->route('login')->withErrors([
            'email' => 'Akun tidak aktif. Hubungi administrator.',
        ]);
    }
}
