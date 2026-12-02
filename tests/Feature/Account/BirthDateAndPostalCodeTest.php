<?php

use App\Models\BuyerProfile;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pcRegions(): void
{
    Region::factory()->regency()->create(['code' => '3273', 'name' => 'Kota Bandung']);
    Region::factory()->district('3273')->create(['code' => '3273010', 'name' => 'Bandung Kulon']);
    Region::factory()->village('3273010')->create(['code' => '3273010001', 'name' => 'Gempol Sari', 'postal_code' => '40215']);
    Region::factory()->village('3273010')->create(['code' => '3273010002', 'name' => 'Cigondewah Kaler', 'postal_code' => '40214']);
    Region::factory()->village('3273010')->create(['code' => '3273010003', 'name' => 'Desa Tanpa Kode', 'postal_code' => null]);

    Region::factory()->district('3273')->create(['code' => '3273020', 'name' => 'Bandung Wetan']);
    Region::factory()->village('3273020')->create(['code' => '3273020001', 'name' => 'Citarum', 'postal_code' => '40115']);

    Region::factory()->district('3273')->create(['code' => '3273030', 'name' => 'Kecamatan Tanpa Data']);
    Region::factory()->village('3273030')->create(['code' => '3273030001', 'name' => 'Desa Kosong']);
}

function pcBuyer(): User
{
    $user = User::factory()->create(['name' => 'Ahmad Hidayat']);
    BuyerProfile::factory()->create(['user_id' => $user->id, 'phone' => '081200000000', 'address' => null]);

    return $user;
}

function pcPayload(array $overrides = []): array
{
    return array_merge(['name' => 'Ahmad Hidayat', 'phone' => '081234567890'], $overrides);
}

function pcAddress(array $overrides = []): array
{
    return array_merge([
        'regency_code' => '3273',
        'district_code' => '3273010',
        'village_code' => '3273010001',
        'postal_code' => '40215',
        'address_detail' => 'Jl. Kopo No. 12, RT 03/RW 05',
    ], $overrides);
}

/* ---------- birth date ---------- */

it('saves the birth date and shows it again on the profile page', function () {
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(['birth_date' => '1998-05-17']))
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->buyerProfile->birth_date->toDateString())->toBe('1998-05-17');

    $this->actingAs($user->fresh())
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Tanggal Lahir')
        ->assertSee('name="birth_date"', false)
        ->assertSee('value="1998-05-17"', false);
});

it('clears the birth date when the field is emptied', function () {
    $user = pcBuyer();
    $user->buyerProfile->update(['birth_date' => '1990-01-02']);

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(['birth_date' => '']))
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->buyerProfile->birth_date)->toBeNull();
});

it('rejects an invalid, future or ancient birth date', function (string $value, string $message) {
    $user = pcBuyer();

    $this->actingAs($user)
        ->from(route('profile.show'))
        ->put(route('profile.update'), pcPayload(['birth_date' => $value]))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasErrors(['birth_date' => $message]);

    expect($user->fresh()->buyerProfile->birth_date)->toBeNull();
})->with([
    'not a date' => ['kemarin', 'Format tanggal lahir tidak valid.'],
    'wrong format' => ['17/05/1998', 'Format tanggal lahir tidak valid.'],
    'future' => [now()->addDay()->toDateString(), 'Tanggal lahir tidak boleh melewati hari ini.'],
    'before 1900' => ['1899-12-31', 'Tanggal lahir tidak valid.'],
]);

it('accepts today as a birth date', function () {
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(['birth_date' => now()->toDateString()]))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();
});

/* ---------- postal code ---------- */

it('offers the postal codes of the kecamatan with the desa code suggested', function () {
    pcRegions();

    $this->actingAs(pcBuyer())
        ->getJson(route('regions.postal-codes', '3273010001'))
        ->assertOk()
        ->assertExactJson([
            'data' => [['code' => '40214', 'name' => '40214'], ['code' => '40215', 'name' => '40215']],
            'suggested' => '40215',
        ]);
});

it('suggests nothing for a desa without a known code but still lists the kecamatan codes', function () {
    pcRegions();

    $this->actingAs(pcBuyer())
        ->getJson(route('regions.postal-codes', '3273010003'))
        ->assertOk()
        ->assertJsonPath('suggested', null)
        ->assertJsonCount(2, 'data');
});

it('returns an empty list for a kecamatan without data or an unknown desa', function () {
    pcRegions();

    $this->actingAs(pcBuyer())->getJson(route('regions.postal-codes', '3273030001'))
        ->assertOk()->assertJsonPath('data', [])->assertJsonPath('suggested', null);
    $this->actingAs(pcBuyer())->getJson(route('regions.postal-codes', '9999999999'))
        ->assertOk()->assertJsonPath('data', []);
});

it('requires authentication for the postal code list', function () {
    $this->getJson(route('regions.postal-codes', '3273010001'))->assertUnauthorized();
});

it('saves the postal code and appends it to the readable address', function () {
    pcRegions();
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(pcAddress()))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    $profile = $user->fresh()->buyerProfile;

    expect($profile->postal_code)->toBe('40215')
        ->and($profile->address)->toBe('Jl. Kopo No. 12, RT 03/RW 05, Gempol Sari, Kec. Bandung Kulon, Kota Bandung, Jawa Barat 40215');
});

it('lets the buyer type a postal code that is not in the suggestions', function () {
    pcRegions();
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(pcAddress(['village_code' => '3273010003', 'postal_code' => '40299'])))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->buyerProfile->postal_code)->toBe('40299');
});

it('keeps the postal code optional', function () {
    pcRegions();
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(pcAddress(['postal_code' => ''])))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->buyerProfile->postal_code)->toBeNull()
        ->and($user->fresh()->buyerProfile->address)->toBe('Jl. Kopo No. 12, RT 03/RW 05, Gempol Sari, Kec. Bandung Kulon, Kota Bandung, Jawa Barat');
});

it('rejects a postal code that is not five digits', function (string $code, string $message) {
    pcRegions();

    $this->actingAs(pcBuyer())
        ->from(route('profile.show'))
        ->put(route('profile.update'), pcPayload(pcAddress(['postal_code' => $code])))
        ->assertSessionHasErrors(['postal_code' => $message]);
})->with([
    'not five digits' => ['4021', 'Kode pos harus terdiri dari 5 angka.'],
    'letters' => ['40a15', 'Kode pos harus terdiri dari 5 angka.'],
]);

it('saves the address of a kecamatan without postal data, with or without a typed code', function () {
    pcRegions();
    $user = pcBuyer();

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(pcAddress(['district_code' => '3273030', 'village_code' => '3273030001', 'postal_code' => ''])))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->buyerProfile->postal_code)->toBeNull()
        ->and($user->fresh()->buyerProfile->village_code)->toBe('3273030001');

    $this->actingAs($user->fresh())
        ->put(route('profile.update'), pcPayload(pcAddress(['district_code' => '3273030', 'village_code' => '3273030001', 'postal_code' => '40123'])))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->buyerProfile->postal_code)->toBe('40123');
});

it('treats a postal code without the rest of the address as incomplete', function () {
    pcRegions();

    $this->actingAs(pcBuyer())
        ->from(route('profile.show'))
        ->put(route('profile.update'), pcPayload(['postal_code' => '40215']))
        ->assertSessionHasErrors(['regency_code', 'district_code', 'village_code', 'address_detail']);
});

it('clears the postal code together with the rest of the address', function () {
    pcRegions();
    $user = pcBuyer();
    $user->buyerProfile->update(pcAddress());

    $this->actingAs($user)
        ->put(route('profile.update'), pcPayload(['regency_code' => '', 'district_code' => '', 'village_code' => '', 'postal_code' => '', 'address_detail' => '']))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->buyerProfile->postal_code)->toBeNull();
});

it('renders the postal code as a typed field with suggestions instead of a dropdown', function () {
    pcRegions();
    $user = pcBuyer();
    $user->buyerProfile->update(pcAddress());

    $html = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();

    expect($html)->toMatch('/<input id="postal-code" name="postal_code" type="text"[^>]*list="postal-suggestions"[^>]*value="40215"/')
        ->and($html)->toContain('<datalist id="postal-suggestions">')
        ->and($html)->toContain('<option value="40214"></option>')
        ->and($html)->toContain('<option value="40215"></option>')
        ->and($html)->not->toMatch('/<select[^>]*name="postal_code"/');
});
