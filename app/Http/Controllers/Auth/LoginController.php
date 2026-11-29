<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Shared session login/logout for all portals (buyer, publisher, administrator).
 *
 * GET entry points stay in the existing demo controllers; only the mutation
 * endpoints live here.
 */
class LoginController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // The named `throttle:login` middleware stores its counter under a hashed key.
        RateLimiter::clear(md5('login'.LoginRequest::throttleKey($request)));
        $request->session()->regenerate();

        return redirect()->to($this->redirectPath($request));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Portal-aware landing page. An explicit local `next` wins only when the
     * stored role can reach that area; otherwise the role default is used.
     */
    private function redirectPath(LoginRequest $request): string
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return route('home');
        }

        $next = $this->safeNext($request->input('next'), $user->role);

        if ($next !== null) {
            return $next;
        }

        return match ($user->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Publisher => $this->publisherHome($user),
            default => route('library'),
        };
    }

    private function publisherHome(User $user): string
    {
        $approved = $user->publisherProfile?->status === PublisherStatus::Approved;

        return $approved ? route('publisher.dashboard') : route('publisher.status');
    }

    private function safeNext(mixed $raw, UserRole $role): ?string
    {
        if (! is_string($raw) || $raw === '' || strlen($raw) > 2048) {
            return null;
        }

        if (! str_starts_with($raw, '/') || str_starts_with($raw, '//') || str_contains($raw, '\\')) {
            return null;
        }

        if (preg_match('/[\x00-\x1f\x7f]/', $raw) === 1) {
            return null;
        }

        $parts = parse_url($raw);

        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return null;
        }

        $path = $parts['path'] ?? '/';

        if (str_starts_with($path, '/admin') && $role !== UserRole::Admin) {
            return null;
        }

        if (str_starts_with($path, '/penerbit') && $role === UserRole::Buyer) {
            return null;
        }

        return $raw;
    }
}
