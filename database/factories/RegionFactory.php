<?php

namespace Database\Factories;

use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Region>
 */
class RegionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('32####'),
            'parent_code' => null,
            'level' => Region::LEVEL_REGENCY,
            'name' => 'Kabupaten '.fake()->city(),
        ];
    }

    public function regency(): static
    {
        return $this->state(fn () => [
            'level' => Region::LEVEL_REGENCY,
            'parent_code' => null,
            'code' => fake()->unique()->numerify('32##'),
        ]);
    }

    public function district(string $regencyCode): static
    {
        return $this->state(fn () => [
            'level' => Region::LEVEL_DISTRICT,
            'parent_code' => $regencyCode,
            'code' => $regencyCode.fake()->unique()->numerify('###'),
            'name' => fake()->streetName(),
        ]);
    }

    public function village(string $districtCode): static
    {
        return $this->state(fn () => [
            'level' => Region::LEVEL_VILLAGE,
            'parent_code' => $districtCode,
            'code' => $districtCode.fake()->unique()->numerify('###'),
            'name' => fake()->streetName(),
        ]);
    }
}
