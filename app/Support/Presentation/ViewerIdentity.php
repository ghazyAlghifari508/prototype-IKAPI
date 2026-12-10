<?php

namespace App\Support\Presentation;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Minimal, safe presentation identity for shared layouts and the client context.
 *
 * Only display-oriented fields are exposed. Nothing here is authorization: B7 middleware and policies
 * remain the only access decision. No password, token, session or financial data is included.
 */
final class ViewerIdentity
{
    /**
     * @return array{authenticated: bool, role: ?string, name: string, initials: string, email: string, portal: ?string, avatar_url: ?string}
     */
    public static function current(): array
    {
        $user = auth()->user();

        return self::forUser($user instanceof Authenticatable ? $user : null);
    }

    /**
     * @return array{authenticated: bool, role: ?string, name: string, initials: string, email: string, portal: ?string, avatar_url: ?string}
     */
    public static function forUser(?Authenticatable $user): array
    {
        if (! $user instanceof User) {
            return [
                'authenticated' => false,
                'role' => null,
                'name' => '',
                'initials' => '',
                'email' => '',
                'portal' => null,
                'avatar_url' => null,
            ];
        }

        $name = trim((string) $user->name);
        $role = $user->role->value;

        return [
            'authenticated' => true,
            'role' => $role,
            'name' => $name,
            'initials' => self::initials($name),
            'email' => (string) $user->email,
            'portal' => match ($role) {
                'publisher' => 'publisher',
                'admin' => 'admin',
                default => 'buyer',
            },
            'avatar_url' => $role === 'buyer' ? $user->buyerProfile?->avatarUrl() : null,
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        if ($parts === [] || $parts[0] === '') {
            return '?';
        }

        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1));
    }
}
