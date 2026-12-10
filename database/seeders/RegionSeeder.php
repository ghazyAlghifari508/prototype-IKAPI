<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Reference data: administrative areas of Jawa Barat (Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan) used by the
 * Shopee-style address selector. Safe for every environment and idempotent (upsert by Kemendagri code).
 *
 *     php artisan db:seed --class=RegionSeeder
 */
class RegionSeeder extends Seeder
{
    private const FILE = 'seeders/data/jabar-regions.json';

    private const POSTAL_FILE = 'seeders/data/jabar-postal-codes.json';

    public function run(): void
    {
        $path = database_path(self::FILE);

        if (! is_file($path)) {
            throw new RuntimeException("Region dataset not found: {$path}");
        }

        /** @var array{regencies?: list<array{code: string, name: string, districts: list<array{code: string, name: string, villages: list<array{0: string, 1: string}>}>}>}|null $data */
        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ! isset($data['regencies'])) {
            throw new RuntimeException('Region dataset is malformed.');
        }

        $postal = $this->postalCodes();
        $now = now();
        $rows = [];

        foreach ($data['regencies'] as $regency) {
            $rows[] = $this->row($regency['code'], null, Region::LEVEL_REGENCY, $regency['name'], $now);

            foreach ($regency['districts'] as $district) {
                $rows[] = $this->row($district['code'], $regency['code'], Region::LEVEL_DISTRICT, $district['name'], $now);

                foreach ($district['villages'] as [$code, $name]) {
                    $rows[] = $this->row($code, $district['code'], Region::LEVEL_VILLAGE, $name, $now, $postal[$code] ?? null);
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Region::query()->upsert($chunk, ['code'], ['parent_code', 'level', 'name', 'postal_code', 'updated_at']);
        }

        $this->command?->info(sprintf('Regions seeded: %d rows.', count($rows)));
    }

    /**
     * Postal code per desa/kelurahan code. The file is optional: without it villages simply have no code.
     *
     * @return array<string, string>
     */
    private function postalCodes(): array
    {
        $path = database_path(self::POSTAL_FILE);
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($data) && is_array($data['villages'] ?? null) ? $data['villages'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $code, ?string $parent, string $level, string $name, \DateTimeInterface $now, ?string $postalCode = null): array
    {
        return [
            'code' => $code,
            'parent_code' => $parent,
            'level' => $level,
            'name' => $name,
            'postal_code' => $postalCode,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
