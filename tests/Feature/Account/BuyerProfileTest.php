<?php

use App\Enums\AccountStatus;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\BuyerProfile;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @return array{regency: Region, district: Region, village: Region}
 */
function seedRegions(): array
{
    $regency = Region::factory()->regency()->create(['code' => '3273', 'name' => 'Kota Bandung']);
    $district = Region::factory()->district('3273')->create(['code' => '3273010', 'name' => 'Bandung Kulon']);
    $village = Region::factory()->village('3273010')->create(['code' => '3273010001', 'name' => 'Gempol Sari']);

    Region::factory()->regency()->create(['code' => '3204', 'name' => 'Kabupaten Bandung']);
    Region::factory()->district('3204')->create(['code' => '3204010', 'name' => 'Ciwidey']);

    return compact('regency', 'district', 'village');
}

function profilePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ahmad Hidayat',
        'phone' => '0812-3456-7890',
        'gender' => 'male',
        'regency_code' => '3273',
        'district_code' => '3273010',
        'village_code' => '3273010001',
        'address_detail' => 'Jl. Kopo No. 12, RT 03/RW 05, samping masjid',
    ], $overrides);
}

function buyerWithProfile(array $profile = []): User
{
    $user = User::factory()->create(['name' => 'Ahmad Hidayat', 'email' => 'ahmad@example.test']);
    BuyerProfile::factory()->create(array_merge(['user_id' => $user->id, 'phone' => '081200000000', 'address' => null], $profile));

    return $user;
}

/* ---------- page ---------- */

it('requires authentication for the profile page and its endpoints', function () {
    $this->get(route('profile.show'))->assertRedirect(route('login'));
    $this->put(route('profile.update'), profilePayload())->assertRedirect(route('login'));
    $this->get(route('profile.avatar'))->assertRedirect(route('login'));
    $this->getJson(route('regions.regencies'))->assertUnauthorized();
});

it('renders the real account data and the address dropdowns', function () {
    seedRegions();
    $user = buyerWithProfile(['gender' => 'female']);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('value="Ahmad Hidayat"', false)
        ->assertSee('value="ahmad@example.test"', false)
        ->assertSee('value="081200000000"', false)
        ->assertSee('action="'.route('profile.update').'"', false)
        ->assertSee('name="_method" value="PUT"', false)
        ->assertSee('Kabupaten/Kota')
        ->assertSee('Kecamatan')
        ->assertSee('Desa/Kelurahan')
        ->assertSee('Detail Alamat')
        ->assertSee('Kota Bandung')
        ->assertSee('Kabupaten Bandung');
});

it('opens the profile of a buyer who has no profile row yet', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.show'))->assertOk();
});

it('preselects the saved address and loads only the matching districts and villages', function () {
    seedRegions();
    $user = buyerWithProfile([
        'regency_code' => '3273', 'district_code' => '3273010', 'village_code' => '3273010001',
        'address_detail' => 'Jl. Kopo No. 12',
    ]);

    $page = $this->actingAs($user)->get(route('profile.show'))->assertOk();

    $page->assertSee('<option value="3273" selected>Kota Bandung</option>', false)
        ->assertSee('<option value="3273010" selected>Bandung Kulon</option>', false)
        ->assertSee('<option value="3273010001" selected>Gempol Sari</option>', false)
        ->assertSee('Jl. Kopo No. 12')
        ->assertDontSee('Ciwidey');
});

/* ---------- update ---------- */

it('saves the profile with a Shopee-style address and confirms with an alert', function () {
    seedRegions();
    $user = buyerWithProfile();

    $this->actingAs($user)
        ->put(route('profile.update'), profilePayload())
        ->assertRedirect(route('profile.show'))
        ->assertSessionHas('status', 'Informasi profil berhasil disimpan.');

    $profile = $user->fresh()->buyerProfile;

    expect($user->fresh()->name)->toBe('Ahmad Hidayat')
        ->and($profile->phone)->toBe('081234567890')
        ->and($profile->gender)->toBe(Gender::Male)
        ->and($profile->regency_code)->toBe('3273')
        ->and($profile->district_code)->toBe('3273010')
        ->and($profile->village_code)->toBe('3273010001')
        ->and($profile->address_detail)->toBe('Jl. Kopo No. 12, RT 03/RW 05, samping masjid')
        ->and($profile->address)->toBe('Jl. Kopo No. 12, RT 03/RW 05, samping masjid, Gempol Sari, Kec. Bandung Kulon, Kota Bandung, Jawa Barat');
});

it('shows the success alert after saving', function () {
    seedRegions();

    $this->actingAs(buyerWithProfile())
        ->followingRedirects()
        ->put(route('profile.update'), profilePayload())
        ->assertOk()
        ->assertSee('Informasi profil berhasil disimpan.')
        ->assertSee('data-ikapi-flash="success"', false);
});

it('creates the profile row on first save and never touches the reading preferences from onboarding', function () {
    seedRegions();
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('profile.update'), profilePayload())->assertRedirect(route('profile.show'));

    expect($user->fresh()->buyerProfile->village_code)->toBe('3273010001');

    $user->fresh()->buyerProfile->update(['reading_preferences' => ['categories' => ['sains'], 'styles' => ['naratif'], 'duration' => '1-2']]);

    $this->actingAs($user->fresh())->put(route('profile.update'), profilePayload());

    expect($user->fresh()->buyerProfile->reading_preferences)->toBe(['categories' => ['sains'], 'styles' => ['naratif'], 'duration' => '1-2']);
});

it('clears the whole address when every address field is emptied', function () {
    seedRegions();
    $user = buyerWithProfile(['regency_code' => '3273', 'district_code' => '3273010', 'village_code' => '3273010001', 'address_detail' => 'Jl. Kopo', 'address' => 'Jl. Kopo, Gempol Sari']);

    $this->actingAs($user)
        ->put(route('profile.update'), profilePayload(['regency_code' => '', 'district_code' => '', 'village_code' => '', 'address_detail' => '']))
        ->assertRedirect(route('profile.show'));

    $profile = $user->fresh()->buyerProfile;

    expect($profile->regency_code)->toBeNull()
        ->and($profile->district_code)->toBeNull()
        ->and($profile->village_code)->toBeNull()
        ->and($profile->address_detail)->toBeNull()
        ->and($profile->address)->toBeNull();
});

it('rejects invalid input with Indonesian messages and changes nothing', function (array $override, string $field, string $message) {
    seedRegions();
    $user = buyerWithProfile();

    $this->actingAs($user)
        ->from(route('profile.show'))
        ->put(route('profile.update'), profilePayload($override))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasErrors([$field => $message]);

    expect($user->fresh()->name)->toBe('Ahmad Hidayat')
        ->and($user->fresh()->buyerProfile->phone)->toBe('081200000000')
        ->and($user->fresh()->buyerProfile->village_code)->toBeNull();
})->with([
    'empty name' => [['name' => ''], 'name', 'Nama lengkap tidak boleh kosong.'],
    'invalid phone' => [['phone' => 'halo'], 'phone', 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.'],
    'unknown gender' => [['gender' => 'x'], 'gender', 'Pilihan jenis kelamin tidak valid.'],
    'regency missing' => [['regency_code' => ''], 'regency_code', 'Pilih Kabupaten/Kota.'],
    'district missing' => [['district_code' => ''], 'district_code', 'Pilih Kecamatan.'],
    'village missing' => [['village_code' => ''], 'village_code', 'Pilih Desa/Kelurahan.'],
    'detail missing' => [['address_detail' => ''], 'address_detail', 'Detail alamat wajib diisi (nama jalan, nomor rumah, RT/RW, patokan).'],
    'detail too short' => [['address_detail' => 'ab'], 'address_detail', 'Detail alamat terlalu singkat. Tulis nama jalan, nomor rumah, RT/RW, atau patokan.'],
    'unknown regency' => [['regency_code' => '9999'], 'regency_code', 'Kabupaten/Kota yang dipilih tidak valid.'],
    'district of another regency' => [['district_code' => '3204010'], 'district_code', 'Kecamatan yang dipilih tidak sesuai dengan Kabupaten/Kota.'],
    'village of another district' => [['village_code' => '3204010999'], 'village_code', 'Desa/Kelurahan yang dipilih tidak sesuai dengan Kecamatan.'],
]);

it('shows validation errors on the page and keeps the typed values', function () {
    seedRegions();
    $user = buyerWithProfile();

    $this->actingAs($user)->from(route('profile.show'))
        ->put(route('profile.update'), profilePayload(['name' => 'Nama Baru', 'phone' => 'halo']));

    $this->actingAs($user)->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Perubahan belum disimpan')
        ->assertSee('Nomor telepon tidak valid.')
        ->assertSee('value="Nama Baru"', false)
        ->assertSee('<option value="3273010" selected>Bandung Kulon</option>', false);
});

it('only updates the signed-in buyer and ignores identity, role and email in the payload', function () {
    seedRegions();
    $me = buyerWithProfile();
    $other = User::factory()->create(['name' => 'Orang Lain', 'email' => 'lain@example.test']);
    BuyerProfile::factory()->create(['user_id' => $other->id, 'phone' => '081311112222']);

    $this->actingAs($me)->put(route('profile.update'), profilePayload([
        'user_id' => $other->id,
        'id' => $other->id,
        'email' => 'diubah@example.test',
        'role' => 'admin',
        'status' => 'suspended',
    ]))->assertRedirect(route('profile.show'));

    expect($other->fresh()->name)->toBe('Orang Lain')
        ->and($other->fresh()->buyerProfile->phone)->toBe('081311112222')
        ->and($me->fresh()->email)->toBe('ahmad@example.test')
        ->and($me->fresh()->role)->toBe(UserRole::Buyer)
        ->and($me->fresh()->status)->toBe(AccountStatus::Active);
});

it('blocks inactive accounts from the profile endpoints', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)->put(route('profile.update'), profilePayload())->assertRedirect(route('login'));
});

/* ---------- photo ---------- */

it('stores an uploaded photo privately and serves it only to its owner', function () {
    Storage::fake('local');
    $owner = buyerWithProfile();
    $stranger = User::factory()->create();

    $this->actingAs($owner)
        ->put(route('profile.update'), profilePayload(['avatar' => UploadedFile::fake()->image('foto.jpg', 300, 300)->size(200), 'regency_code' => '', 'district_code' => '', 'village_code' => '', 'address_detail' => '']))
        ->assertRedirect(route('profile.show'));

    $path = $owner->fresh()->buyerProfile->avatar_path;

    expect($path)->toStartWith('avatars/');
    Storage::disk('local')->assertExists($path);

    $this->actingAs($owner)->get(route('profile.avatar'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs($stranger)->get(route('profile.avatar'))->assertNotFound();
});

it('replaces the photo and deletes the previous file', function () {
    Storage::fake('local');
    $user = buyerWithProfile();
    $noAddress = ['regency_code' => '', 'district_code' => '', 'village_code' => '', 'address_detail' => ''];

    $this->actingAs($user)->put(route('profile.update'), profilePayload($noAddress + ['avatar' => UploadedFile::fake()->image('satu.png')]));
    $first = $user->fresh()->buyerProfile->avatar_path;

    $this->actingAs($user)->put(route('profile.update'), profilePayload($noAddress + ['avatar' => UploadedFile::fake()->image('dua.png')]));
    $second = $user->fresh()->buyerProfile->avatar_path;

    expect($second)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);
});

it('removes the photo on request', function () {
    Storage::fake('local');
    $user = buyerWithProfile();
    $noAddress = ['regency_code' => '', 'district_code' => '', 'village_code' => '', 'address_detail' => ''];

    $this->actingAs($user)->put(route('profile.update'), profilePayload($noAddress + ['avatar' => UploadedFile::fake()->image('satu.png')]));
    $path = $user->fresh()->buyerProfile->avatar_path;

    $this->actingAs($user)->put(route('profile.update'), profilePayload($noAddress + ['remove_avatar' => '1']))->assertRedirect(route('profile.show'));

    expect($user->fresh()->buyerProfile->avatar_path)->toBeNull();
    Storage::disk('local')->assertMissing($path);
    $this->actingAs($user)->get(route('profile.avatar'))->assertNotFound();
});

it('rejects photos that are not images or are too large and keeps the saved photo', function (UploadedFile $file, string $message) {
    Storage::fake('local');
    $user = buyerWithProfile(['avatar_path' => 'avatars/existing.jpg']);
    Storage::disk('local')->put('avatars/existing.jpg', 'x');

    $this->actingAs($user)
        ->from(route('profile.show'))
        ->put(route('profile.update'), profilePayload(['avatar' => $file, 'regency_code' => '', 'district_code' => '', 'village_code' => '', 'address_detail' => '']))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasErrors(['avatar' => $message]);

    expect($user->fresh()->buyerProfile->avatar_path)->toBe('avatars/existing.jpg');
    Storage::disk('local')->assertExists('avatars/existing.jpg');
})->with([
    'pdf' => [fn () => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'), 'Berkas foto harus berupa gambar.'],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'), 'Berkas foto harus berupa gambar.'],
    'too large' => [fn () => UploadedFile::fake()->image('besar.jpg')->size(3000), 'Ukuran foto maksimal 2 MB.'],
]);

/* ---------- region endpoints ---------- */

it('lists regencies, then only the districts and villages under the chosen parent', function () {
    seedRegions();
    $user = User::factory()->create();

    $this->actingAs($user)->getJson(route('regions.regencies'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Kabupaten Bandung')
        ->assertJsonPath('data.1.name', 'Kota Bandung')
        ->assertJsonCount(2, 'data');

    $this->actingAs($user)->getJson(route('regions.districts', ['regency' => '3273']))
        ->assertOk()
        ->assertExactJson(['data' => [['code' => '3273010', 'name' => 'Bandung Kulon']]]);

    $this->actingAs($user)->getJson(route('regions.villages', ['district' => '3273010']))
        ->assertOk()
        ->assertExactJson(['data' => [['code' => '3273010001', 'name' => 'Gempol Sari']]]);

    $this->actingAs($user)->getJson(route('regions.districts', ['regency' => '9999']))
        ->assertOk()->assertExactJson(['data' => []]);
});

it('rejects malformed region codes at the route level', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/wilayah/kabupaten-kota/abc/kecamatan')
        ->assertNotFound();
});

it('no longer shows the favourite category picker on the profile page', function () {
    seedRegions();

    $this->actingAs(buyerWithProfile())
        ->get(route('profile.show'))
        ->assertOk()
        ->assertDontSee('Kategori Bacaan Favorit')
        ->assertDontSee('name="categories[]"', false);
});
