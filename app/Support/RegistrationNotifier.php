<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Mail\AccountRegisteredMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the "you are registered" email. A mail outage must never undo or block a registration that already
 * succeeded, so failures are logged (without the password) and swallowed.
 */
final class RegistrationNotifier
{
    public static function send(User $user, bool $hasPassword = true, ?string $publisherName = null): bool
    {
        try {
            Mail::to($user->email)->send(new AccountRegisteredMail(
                user: $user,
                hasPassword: $hasPassword,
                accountType: $user->role === UserRole::Publisher ? 'Penerbit' : 'Pembeli',
                loginUrl: route('login', ['role' => $user->role === UserRole::Publisher ? 'publisher' : 'buyer']),
                publisherName: $publisherName,
            ));

            return true;
        } catch (Throwable $e) {
            Log::warning('Registration email could not be sent.', [
                'user_id' => $user->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
