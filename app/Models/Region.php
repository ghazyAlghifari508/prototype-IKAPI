<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One administrative area of Jawa Barat. Levels: regency (Kabupaten/Kota) -> district (Kecamatan) -> village
 * (Desa/Kelurahan), chained through parent_code. Reference data: filled by RegionSeeder, read-only at runtime.
 */
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    public const LEVEL_REGENCY = 'regency';

    public const LEVEL_DISTRICT = 'district';

    public const LEVEL_VILLAGE = 'village';

    protected $fillable = [
        'code', 'parent_code', 'level', 'name', 'postal_code',
    ];

    /**
     * Distinct postal codes known for the villages of one kecamatan, sorted. This is the option list of the
     * "Kode Pos" dropdown; the postal code of the chosen desa/kelurahan is preselected when it is known.
     *
     * @return list<string>
     */
    public static function districtPostalCodes(string $districtCode): array
    {
        /** @var list<string> $codes */
        $codes = static::query()
            ->where('level', self::LEVEL_VILLAGE)
            ->where('parent_code', $districtCode)
            ->whereNotNull('postal_code')
            ->distinct()
            ->orderBy('postal_code')
            ->pluck('postal_code')
            ->map(static fn (mixed $code): string => (string) $code)
            ->values()
            ->all();

        return $codes;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRegencies(Builder $query): Builder
    {
        return $query->where('level', self::LEVEL_REGENCY);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeChildrenOf(Builder $query, string $level, string $parentCode): Builder
    {
        return $query->where('level', $level)->where('parent_code', $parentCode);
    }
}
