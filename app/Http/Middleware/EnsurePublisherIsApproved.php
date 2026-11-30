<?php

namespace App\Http\Middleware;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Publisher portal eligibility.
 *
 * Account activation (active middleware) and publisher approval are separate
 * lifecycles. Approved publishers reach the portal; pending/rejected
 * publishers are redirected to their status page; a publisher role without a
 * profile is denied (deny by default).
 */
class EnsurePublisherIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);
        abort_unless($user->role === UserRole::Publisher, 403);

        $profile = $user->publisherProfile;

        abort_if($profile === null, 403);

        if ($profile->status === PublisherStatus::Approved) {
            return $next($request);
        }

        return redirect()->route('publisher.status');
    }
}
