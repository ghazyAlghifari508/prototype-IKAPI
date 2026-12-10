<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * Read-only region lists for the cascading address selector (Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan).
 * Reference data only; unknown parents simply yield an empty list.
 */
class RegionController extends Controller
{
    public function regencies(): JsonResponse
    {
        return $this->respond(Region::query()->regencies()->orderBy('name')->get(['code', 'name']));
    }

    public function districts(string $regency): JsonResponse
    {
        return $this->respond(
            Region::query()->childrenOf(Region::LEVEL_DISTRICT, $regency)->orderBy('name')->get(['code', 'name']),
        );
    }

    public function villages(string $district): JsonResponse
    {
        return $this->respond(
            Region::query()->childrenOf(Region::LEVEL_VILLAGE, $district)->orderBy('name')->get(['code', 'name']),
        );
    }

    /**
     * Postal codes of the kecamatan that the desa/kelurahan belongs to. `suggested` is the code known for that
     * desa/kelurahan itself (null when the dataset has none); the dropdown preselects it.
     */
    public function postalCodes(string $village): JsonResponse
    {
        $region = Region::query()->where('level', Region::LEVEL_VILLAGE)->where('code', $village)->first();

        $codes = $region === null ? [] : Region::districtPostalCodes((string) $region->parent_code);

        return response()->json([
            'data' => array_map(fn (string $code): array => ['code' => $code, 'name' => $code], $codes),
            'suggested' => $region?->postal_code,
        ]);
    }

    /**
     * @param  Collection<int, Region>  $regions
     */
    private function respond($regions): JsonResponse
    {
        return response()->json(['data' => $regions->map(fn (Region $r): array => [
            'code' => $r->code,
            'name' => $r->name,
        ])->values()]);
    }
}
