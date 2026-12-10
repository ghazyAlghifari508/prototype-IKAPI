<?php

namespace App\Support;

/**
 * Allowed values of the buyer reading preferences collected by the onboarding wizard and edited on the profile
 * page. Keys are what is persisted in buyer_profiles.reading_preferences; labels are presentation only.
 */
final class ReadingPreferences
{
    /** @var array<string, string> */
    public const CATEGORIES = [
        'sastra' => 'Sastra & Fiksi',
        'pendidikan' => 'Pendidikan',
        'budaya' => 'Budaya & Tradisi',
        'bisnis' => 'Bisnis & Ekonomi',
        'anak' => 'Anak & Remaja',
        'sejarah' => 'Sejarah & Biografi',
        'sains' => 'Sains & Teknologi',
        'agama' => 'Agama & Filsafat',
        'kesehatan' => 'Kesehatan & Gaya Hidup',
        'seni' => 'Seni & Desain',
        'bahasa' => 'Bahasa & Sastra Daerah',
        'lainnya' => 'Lainnya',
    ];

    /** @var array<string, string> */
    public const STYLES = [
        'ringan' => 'Ringan & mudah diikuti',
        'mendalam' => 'Mendalam & detail',
        'naratif' => 'Naratif & bercerita',
        'inspiratif' => 'Inspiratif & reflektif',
    ];

    /** @var array<string, string> */
    public const DURATIONS = [
        'lt15' => 'Kurang dari 15 menit',
        '15-30' => '15 - 30 menit',
        '30-60' => '30 - 60 menit',
        '1-2' => '1 - 2 jam',
        'gt2' => 'Lebih dari 2 jam',
    ];

    /**
     * @return list<string>
     */
    public static function categoryKeys(): array
    {
        return array_keys(self::CATEGORIES);
    }

    /**
     * @return list<string>
     */
    public static function styleKeys(): array
    {
        return array_keys(self::STYLES);
    }

    /**
     * @return list<string>
     */
    public static function durationKeys(): array
    {
        return array_keys(self::DURATIONS);
    }
}
