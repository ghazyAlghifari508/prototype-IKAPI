<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Password reset email in Indonesian, rendered with the same visual style as the registration email.
 * The signed token is handled by Laravel's password broker: it is stored hashed, expires after
 * `auth.passwords.users.expire` minutes and can be used once.
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi akun IKAPI Jawa Barat')
            ->view(
                ['emails.password-reset', 'emails.password-reset-text'],
                [
                    'name' => (string) $notifiable->name,
                    'email' => (string) $notifiable->getEmailForPasswordReset(),
                    'url' => $this->resetUrl($notifiable),
                    'minutes' => $minutes,
                ],
            );
    }
}
