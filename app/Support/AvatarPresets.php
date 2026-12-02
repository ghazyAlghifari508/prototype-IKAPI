<?php

namespace App\Support;

/**
 * Built-in avatars a buyer can pick instead of uploading a photo. Files live in public/assets/avatars/<key>.png.
 */
final class AvatarPresets
{
    public const LABELS = [
        'hijab-pink' => 'Pembaca berhijab merah muda',
        'gadis-oranye' => 'Gadis berbaju kuning',
        'pria-batik' => 'Pemuda berblangkon batik',
        'anak-laki' => 'Anak laki-laki membaca',
        'hijab-hijau' => 'Pembaca berhijab hijau',
        'gadis-kuncir' => 'Gadis berkuncir dua',
        'beruang' => 'Beruang kutu buku',
        'burung-hantu' => 'Burung hantu pintar',
        'kelinci' => 'Kelinci pembaca',
        'kucing' => 'Kucing di tumpukan buku',
        'harimau' => 'Harimau pembaca',
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function isValid(mixed $key): bool
    {
        return is_string($key) && array_key_exists($key, self::LABELS);
    }

    public static function url(string $key): string
    {
        return asset('assets/avatars/'.$key.'.png');
    }
}
