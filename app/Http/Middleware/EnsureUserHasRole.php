<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role gate for protected route groups.
 *
 * Roles come from the authenticated user record; route parameters only declare
 * which persisted roles are accepted. Unknown roles or invalid parameters deny.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);

        foreach ($roles as $role) {
            if (UserRole::tryFrom($role) === $user->role) {
                return $next($request);
            }
        }

        abort(403);
    }
}
