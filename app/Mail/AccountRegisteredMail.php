<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirmation sent right after a successful registration: tells the person their email is now registered at
 * IKAPI Jawa Barat. The password is never part of the message: it is shown only as "***" (the mailable does not
 * even receive it). $hasPassword is false for accounts created through Google sign-in.
 */
class AccountRegisteredMail extends Mailable
{
    public function __construct(
        public readonly User $user,
        public readonly bool $hasPassword,
        public readonly string $accountType,
        public readonly string $loginUrl,
        public readonly ?string $publisherName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pendaftaran berhasil - akunmu sudah terdaftar di IKAPI Jawa Barat',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-registered',
            text: 'emails.account-registered-text',
        );
    }
}
