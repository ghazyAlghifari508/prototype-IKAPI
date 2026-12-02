<?php

use App\Models\Region;
use Database\Seeders\RegionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds every region of Jawa Barat with its postal codes, idempotently', function () {
    $this->seed(RegionSeeder::class);

    $counts = fn () => [
        Region::query()->where('level', Region::LEVEL_REGENCY)->count(),
        Region::query()->where('level', Region::LEVEL_DISTRICT)->count(),
        Region::query()->where('level', Region::LEVEL_VILLAGE)->count(),
    ];

    expect($counts())->toBe([27, 627, 5832]);

    $withPostal = Region::query()->where('level', Region::LEVEL_VILLAGE)->whereNotNull('postal_code')->count();
    expect($withPostal)->toBeGreaterThan(5500);

    $this->seed(RegionSeeder::class);

    expect($counts())->toBe([27, 627, 5832])
        ->and(Region::query()->whereNotNull('postal_code')->count())->toBe($withPostal);
});

it('only stores five digit postal codes on villages', function () {
    $this->seed(RegionSeeder::class);

    expect(Region::query()->whereNotNull('postal_code')->where('level', '!=', Region::LEVEL_VILLAGE)->count())->toBe(0)
        ->and(Region::query()->whereNotNull('postal_code')->whereRaw("postal_code NOT REGEXP '^[0-9]{5}$'")->count())->toBe(0);
});

it('exposes the postal codes of a real kecamatan (Bandung Kulon)', function () {
    $this->seed(RegionSeeder::class);

    $codes = Region::districtPostalCodes('3273010');

    expect($codes)->not->toBeEmpty()->and($codes)->each->toMatch('/^402\d\d$/');
});
