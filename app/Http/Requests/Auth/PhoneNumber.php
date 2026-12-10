<?php

namespace App\Http\Requests\Auth;

/**
 * Indonesian phone number handling shared by registration and profile forms.
 *
 * Input is normalised to digits (with an optional leading +), then must start with 0, 62 or +62 and have
 * 9-14 digits in total. Both mobile and landline numbers are accepted.
 */
final class PhoneNumber
{
    public const PATTERN = '/^(?:\+62|62|0)[0-9]{8,13}$/';

    public const MESSAGE = 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.';

    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $clean = preg_replace('/[\s().\-]+/', '', trim($value));

        return $clean === '' ? null : $clean;
    }

    public static function rule(): string
    {
        return 'regex:'.self::PATTERN;
    }
}
