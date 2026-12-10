<?php

namespace App\Support;

/**
 * Describes the device behind a request from its User-Agent header. Pure display helper: nothing here is used for
 * authentication or authorisation.
 *
 * Limits of what a browser reveals: the exact model (for example "SM-S918B" or "X6871") is only present in older
 * Android User-Agents or, in Chromium browsers, through the client hints that resources/js/ikapi/p6/account/device.js
 * reads. Marketing names, Safari/Firefox on phones and Windows 10 versus 11 cannot be told from the header alone.
 */
final class DeviceDetector
{
    /**
     * @return array{type: string, type_label: string, os: string, browser: string, model: ?string, name: string, icon: string}
     */
    public static function parse(?string $userAgent): array
    {
        $ua = is_string($userAgent) ? mb_substr($userAgent, 0, 512) : '';

        $os = self::os($ua);
        $type = self::type($ua);
        $model = self::model($ua);
        $browser = self::browser($ua);

        $typeLabel = match ($type) {
            'mobile' => 'Ponsel',
            'tablet' => 'Tablet',
            'desktop' => 'Komputer / Laptop',
            default => 'Perangkat tidak dikenal',
        };

        return [
            'type' => $type,
            'type_label' => $typeLabel,
            'os' => $os,
            'browser' => $browser,
            // Most specific label first: the phone model, then the family of the device, then the operating system.
            'model' => $model,
            'name' => $model ?? self::familyName($ua, $os, $typeLabel),
            'icon' => match ($type) {
                'mobile' => 'smartphone',
                'tablet' => 'tablet_mac',
                'desktop' => 'computer',
                default => 'devices',
            },
        ];
    }

    private static function type(string $ua): string
    {
        if ($ua === '') {
            return 'unknown';
        }

        if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) === 1 || (str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile'))) {
            return 'tablet';
        }

        if (preg_match('/Mobile|iPhone|iPod|Android|Windows Phone/i', $ua) === 1) {
            return 'mobile';
        }

        return preg_match('/Windows|Macintosh|X11|Linux|CrOS/i', $ua) === 1 ? 'desktop' : 'unknown';
    }

    private static function os(string $ua): string
    {
        if (preg_match('/Windows NT ([0-9.]+)/', $ua, $m) === 1) {
            return match ($m[1]) {
                // Windows 10 and 11 both report NT 10.0; the client hints settle it (see device.js).
                '10.0' => 'Windows 10 / 11',
                '6.3' => 'Windows 8.1',
                '6.2' => 'Windows 8',
                '6.1' => 'Windows 7',
                default => 'Windows',
            };
        }

        if (preg_match('/Android ([0-9.]+)/', $ua, $m) === 1) {
            return 'Android '.$m[1];
        }

        if (preg_match('/(?:iPhone|CPU) OS ([0-9_]+)/', $ua, $m) === 1) {
            return (str_contains($ua, 'iPad') ? 'iPadOS ' : 'iOS ').str_replace('_', '.', $m[1]);
        }

        return match (true) {
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') || str_contains($ua, 'X11') => 'Linux',
            default => 'Sistem operasi tidak dikenal',
        };
    }

    private static function browser(string $ua): string
    {
        // Order matters: Edge, Opera and Samsung Internet also contain "Chrome" and "Safari".
        $known = [
            'Edg' => 'Microsoft Edge',
            'EdgA' => 'Microsoft Edge',
            'EdgiOS' => 'Microsoft Edge',
            'OPR' => 'Opera',
            'SamsungBrowser' => 'Samsung Internet',
            'Firefox' => 'Firefox',
            'FxiOS' => 'Firefox',
            'CriOS' => 'Chrome',
            'Chrome' => 'Chrome',
        ];

        foreach ($known as $token => $name) {
            if (preg_match('#\b'.$token.'/([0-9]+)#', $ua, $m) === 1) {
                return $name.' '.$m[1];
            }
        }

        if (str_contains($ua, 'Safari') && preg_match('#Version/([0-9]+)#', $ua, $m) === 1) {
            return 'Safari '.$m[1];
        }

        return str_contains($ua, 'Safari') ? 'Safari' : 'Browser tidak dikenal';
    }

    /**
     * Phone/tablet model from a classic Android User-Agent ("Linux; Android 13; SM-S918B Build/..."). Chrome's
     * reduced User-Agent hides it behind the placeholder "K", which is treated as unknown.
     */
    private static function model(string $ua): ?string
    {
        if (preg_match('/Android [0-9.]+; ([^;)]+?)(?: Build\/[^;)]*)?(?:;|\))/', $ua, $m) !== 1) {
            return null;
        }

        $model = trim($m[1]);

        if ($model === '' || $model === 'K' || strcasecmp($model, 'Android') === 0 || str_starts_with($model, 'wv')) {
            return null;
        }

        return mb_substr($model, 0, 60);
    }

    private static function familyName(string $ua, string $os, string $typeLabel): string
    {
        return match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Macintosh') => 'Mac',
            str_starts_with($os, 'Windows') => 'PC Windows',
            str_starts_with($os, 'Android') => 'Perangkat Android',
            default => $typeLabel,
        };
    }
}
