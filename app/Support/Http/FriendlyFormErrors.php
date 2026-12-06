<?php

namespace App\Support\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Turns the two raw browser error pages that a person can hit on a form into a normal alert:
 *   - 429 (too many attempts)  -> "Terlalu banyak percobaan. Coba lagi dalam N detik/menit."
 *   - 419 (page/CSRF expired)  -> "Sesi halaman sudah berakhir. Silakan ulangi."
 * The visitor is sent back to the form they were on (typed values kept, passwords never). JSON/AJAX callers keep
 * the standard status codes.
 */
final class FriendlyFormErrors
{
    /** Where to go when there is no usable "previous page", keyed by the route that failed. */
    private const FALLBACK = [
        'login.store' => 'login',
        'register.store' => 'register',
        'register.publisher.store' => 'register',
        'password.email' => 'password.request',
        'password.update' => 'password.request',
        'login.google.link.store' => 'login',
    ];

    public static function render(HttpExceptionInterface $e, Request $request): ?RedirectResponse
    {
        $status = $e->getStatusCode();

        if (! in_array($status, [419, 429], true) || $request->expectsJson() || $request->ajax()) {
            return null;
        }

        $message = $status === 429
            ? self::throttleMessage((int) ($e->getHeaders()['Retry-After'] ?? 60))
            : 'Sesi halaman sudah berakhir. Silakan ulangi.';

        $name = $request->route()?->getName();
        $fallback = route(self::FALLBACK[$name] ?? 'login');
        $previous = url()->previous($fallback);

        // Go back to the page the form was on, but only within this site (never to a foreign Referer) and never for
        // a GET (a failed GET is not a form: it goes to the fallback page).
        $sameSite = parse_url($previous, PHP_URL_HOST) === $request->getHost();
        $target = $request->isMethod('GET') || ! $sameSite ? $fallback : $previous;

        return redirect()->to($target)
            ->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token']))
            ->with('error', $message);
    }

    private static function throttleMessage(int $seconds): string
    {
        $seconds = max(1, $seconds);

        return $seconds >= 60
            ? 'Terlalu banyak percobaan. Silakan coba lagi dalam '.(int) ceil($seconds / 60).' menit.'
            : 'Terlalu banyak percobaan. Silakan coba lagi dalam '.$seconds.' detik.';
    }
}
