<?php

use App\Enums\AccountStatus;
use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\IkapiMember;
use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function publisherPayload(array $overrides = []): array
{
    return array_merge([
        'publisher_name' => 'Penerbit Nusantara Jabar',
        'ikapi_member_number' => '042/JBA/2018',
        'address' => 'Jl. Cinambo No. 135, Cisaranten Wetan, Bandung 40294',
        'pic_name' => 'Asep Sunandar',
        'email' => 'redaksi@nusantara.test',
        'phone' => '022-7834112',
        'password' => 'Portal12345',
        'password_confirmation' => 'Portal12345',
        'terms' => '1',
        '_form' => 'publisher',
    ], $overrides);
}

beforeEach(function () {
    IkapiMember::factory()->create(['member_number' => '042/JBA/2018', 'publisher_name' => 'Kiblat Buku Utama', 'city' => 'Kota Bandung']);
});

/* ---------- member number suggestions ---------- */

it('suggests IKAPI members by number or name for the registration form', function () {
    IkapiMember::factory()->create(['member_number' => '018/JBA/2012', 'publisher_name' => 'UPI Press']);

    $this->getJson(route('ikapi-members.search', ['q' => '042']))
        ->assertOk()
        ->assertJsonPath('data.0.member_number', '042/JBA/2018')
        ->assertJsonPath('data.0.publisher_name', 'Kiblat Buku Utama')
        ->assertJsonPath('data.0.available', true)
        ->assertJsonCount(1, 'data');

    $this->getJson(route('ikapi-members.search', ['q' => 'upi']))
        ->assertOk()
        ->assertJsonPath('data.0.member_number', '018/JBA/2012');
});

it('returns no suggestions for a query shorter than two characters', function () {
    $this->getJson(route('ikapi-members.search', ['q' => '0']))->assertOk()->assertExactJson(['data' => []]);
    $this->getJson(route('ikapi-members.search'))->assertOk()->assertExactJson(['data' => []]);
});

it('limits suggestions, hides inactive members and flags numbers that are already claimed', function () {
    IkapiMember::factory()->count(12)->sequence(fn ($s) => ['member_number' => sprintf('9%02d/JBA/2020', $s->index), 'publisher_name' => 'Penerbit Contoh '.$s->index])->create();
    IkapiMember::factory()->inactive()->create(['member_number' => '999/JBA/2020', 'publisher_name' => 'Penerbit Nonaktif']);

    $this->getJson(route('ikapi-members.search', ['q' => '/JBA/2020']))
        ->assertOk()
        ->assertJsonCount(8, 'data');

    $this->getJson(route('ikapi-members.search', ['q' => '999/JBA']))->assertOk()->assertJsonCount(0, 'data');

    PublisherProfile::factory()->create(['ikapi_member_number' => '042/JBA/2018']);

    $this->getJson(route('ikapi-members.search', ['q' => '042/JBA']))
        ->assertOk()
        ->assertJsonPath('data.0.available', false);
});

it('treats LIKE wildcards in the query literally', function () {
    $this->getJson(route('ikapi-members.search', ['q' => '%%']))->assertOk()->assertJsonCount(0, 'data');
});

it('is rate limited per client', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson(route('ikapi-members.search', ['q' => '04']))->assertOk();
    }

    $this->getJson(route('ikapi-members.search', ['q' => '04']))->assertStatus(429);
});

/* ---------- registration ---------- */

it('creates a pending publisher application, signs the applicant in and opens the status page', function () {
    $response = $this->post(route('register.publisher.store'), publisherPayload());

    $response->assertRedirect(route('publisher.status'))->assertSessionHas('status');

    $user = User::query()->where('email', 'redaksi@nusantara.test')->firstOrFail();
    $profile = $user->publisherProfile;

    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Publisher)
        ->and($user->status)->toBe(AccountStatus::Active)
        ->and($user->name)->toBe('Asep Sunandar')
        ->and(Hash::check('Portal12345', $user->password))->toBeTrue()
        ->and($profile->status)->toBe(PublisherStatus::Pending)
        ->and($profile->approved_at)->toBeNull()
        ->and($profile->publisher_name)->toBe('Penerbit Nusantara Jabar')
        ->and($profile->slug)->toBe('penerbit-nusantara-jabar')
        ->and($profile->ikapi_member_number)->toBe('042/JBA/2018')
        ->and($profile->phone)->toBe('0227834112')
        ->and(PublisherVerification::query()->count())->toBe(0);
});

it('shows the waiting-for-verification page with the real application data right after submitting', function () {
    $this->followingRedirects()
        ->post(route('register.publisher.store'), publisherPayload())
        ->assertOk()
        ->assertSee('Pendaftaran penerbit sedang ditinjau')
        ->assertSee('Menunggu persetujuan')
        ->assertSee('Penerbit Nusantara Jabar')
        ->assertSee('042/JBA/2018')
        ->assertSee('Pengajuan terkirim')
        ->assertSee('data-ikapi-flash="success"', false);
});

it('accepts the member number in any letter case or spacing and stores the registry spelling', function () {
    $this->post(route('register.publisher.store'), publisherPayload(['ikapi_member_number' => ' 042 / jba / 2018 ']))
        ->assertRedirect(route('publisher.status'));

    expect(PublisherProfile::query()->firstOrFail()->ikapi_member_number)->toBe('042/JBA/2018');
});

it('never trusts a browser supplied role, status or approval', function () {
    $this->post(route('register.publisher.store'), publisherPayload([
        'role' => 'admin',
        'status' => 'approved',
        'approved_at' => now()->toDateTimeString(),
        'user_id' => 1,
    ]))->assertRedirect(route('publisher.status'));

    $user = User::query()->where('email', 'redaksi@nusantara.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Publisher)
        ->and($user->publisherProfile->status)->toBe(PublisherStatus::Pending)
        ->and($user->publisherProfile->approved_at)->toBeNull();
});

it('gives publishers with the same name distinct slugs', function () {
    IkapiMember::factory()->create(['member_number' => '018/JBA/2012']);

    $this->post(route('register.publisher.store'), publisherPayload())->assertRedirect();
    auth()->logout();
    $this->post(route('register.publisher.store'), publisherPayload([
        'ikapi_member_number' => '018/JBA/2012',
        'email' => 'lain@nusantara.test',
    ]))->assertRedirect();

    expect(PublisherProfile::query()->orderBy('id')->pluck('slug')->all())
        ->toBe(['penerbit-nusantara-jabar', 'penerbit-nusantara-jabar-2']);
});

it('rejects invalid applications with Indonesian messages and creates nothing', function (array $override, string $field, string $message) {
    $this->from(route('register', ['role' => 'publisher']))
        ->post(route('register.publisher.store'), publisherPayload($override))
        ->assertRedirect(route('register', ['role' => 'publisher']))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
    expect(User::query()->count())->toBe(0)->and(PublisherProfile::query()->count())->toBe(0);
})->with([
    'missing publisher name' => [['publisher_name' => ''], 'publisher_name', 'Nama penerbit wajib diisi.'],
    'missing member number' => [['ikapi_member_number' => ''], 'ikapi_member_number', 'Nomor anggota IKAPI wajib diisi.'],
    'unknown member number' => [['ikapi_member_number' => '777/JBA/2099'], 'ikapi_member_number', 'Nomor anggota IKAPI tidak ditemukan di data keanggotaan. Pilih dari daftar saran.'],
    'address too short' => [['address' => 'Bandung'], 'address', 'Alamat penerbit terlalu singkat. Tulis alamat lengkap dengan kota dan kode pos.'],
    'missing pic' => [['pic_name' => ''], 'pic_name', 'Nama penanggung jawab wajib diisi.'],
    'invalid email' => [['email' => 'redaksi'], 'email', 'Masukkan format email yang benar.'],
    'invalid phone' => [['phone' => 'abc'], 'phone', 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.'],
    'weak password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password', 'Kata sandi minimal 8 karakter.'],
    'password mismatch' => [['password_confirmation' => 'Lain12345'], 'password', 'Konfirmasi kata sandi tidak sama.'],
    'terms not accepted' => [['terms' => ''], 'terms', 'Persetujuan ketentuan wajib dicentang.'],
]);

it('rejects a member number that is inactive in the registry', function () {
    IkapiMember::factory()->inactive()->create(['member_number' => '555/JBA/2020']);

    $this->from(route('register'))
        ->post(route('register.publisher.store'), publisherPayload(['ikapi_member_number' => '555/JBA/2020']))
        ->assertSessionHasErrors('ikapi_member_number');

    expect(PublisherProfile::query()->count())->toBe(0);
});

it('rejects a member number that already belongs to another publisher', function () {
    PublisherProfile::factory()->create(['ikapi_member_number' => '042/JBA/2018']);

    $this->from(route('register'))
        ->post(route('register.publisher.store'), publisherPayload())
        ->assertSessionHasErrors(['ikapi_member_number' => 'Nomor anggota IKAPI ini sudah digunakan pada pendaftaran penerbit lain.']);

    expect(PublisherProfile::query()->count())->toBe(1);
});

it('rejects an office email that already has an account', function () {
    User::factory()->create(['email' => 'redaksi@nusantara.test']);

    $this->from(route('register'))
        ->post(route('register.publisher.store'), publisherPayload())
        ->assertSessionHasErrors(['email' => 'Email kantor sudah terdaftar. Gunakan email lain atau masuk dengan akun yang ada.']);

    expect(PublisherProfile::query()->count())->toBe(0);
});

it('reopens the publisher tab with the typed values after a rejected submit', function () {
    $this->from(route('register'))->post(route('register.publisher.store'), publisherPayload(['ikapi_member_number' => '777/JBA/2099']));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-initial-role="publisher"', false)
        ->assertSee('value="Penerbit Nusantara Jabar"', false)
        ->assertSee('Nomor anggota IKAPI tidak ditemukan di data keanggotaan.')
        ->assertDontSee('Portal12345');
});

/* ---------- pending applicants and the status page ---------- */

it('keeps a pending publisher out of the portal and sends them to the status page', function () {
    $this->post(route('register.publisher.store'), publisherPayload());

    $this->get(route('publisher.dashboard'))->assertRedirect(route('publisher.status'));
    $this->get(route('publisher.books'))->assertRedirect(route('publisher.status'));
});

it('lets a pending applicant sign in again and still land on the status page', function () {
    $this->post(route('register.publisher.store'), publisherPayload());
    $this->post(route('logout'));

    $this->post(route('login.store'), ['email' => 'redaksi@nusantara.test', 'password' => 'Portal12345'])
        ->assertRedirect(route('publisher.status'));
});

it('tells a pending applicant plainly when the status has not changed', function () {
    $this->post(route('register.publisher.store'), publisherPayload());

    $this->get(route('publisher.status', ['periksa' => 1]))
        ->assertOk()
        ->assertSee('Status belum berubah')
        ->assertSee('data-ikapi-flash="info"', false);
});

it('shows the approved state with a dashboard link', function () {
    $profile = PublisherProfile::factory()->approved()->create();

    $this->actingAs($profile->user)
        ->get(route('publisher.status', ['periksa' => 1]))
        ->assertOk()
        ->assertSee('Pendaftaran penerbit disetujui')
        ->assertSee('href="'.route('publisher.dashboard').'"', false)
        ->assertSee('data-ikapi-flash="success"', false);
});

it('shows the rejection reason recorded by an administrator', function () {
    $profile = PublisherProfile::factory()->rejected()->create();
    PublisherVerification::factory()->create([
        'publisher_profile_id' => $profile->id,
        'decision' => 'rejected',
        'reason' => 'Dokumen legalitas belum lengkap.',
    ]);

    $this->actingAs($profile->user)
        ->get(route('publisher.status'))
        ->assertOk()
        ->assertSee('Pendaftaran penerbit belum dapat disetujui')
        ->assertSee('Dokumen legalitas belum lengkap.');
});

it('only shows a publisher their own application', function () {
    PublisherProfile::factory()->pending()->create(['publisher_name' => 'Milik Orang Lain']);
    $mine = PublisherProfile::factory()->pending()->create(['publisher_name' => 'Milik Saya']);

    $this->actingAs($mine->user)
        ->get(route('publisher.status'))
        ->assertOk()
        ->assertSee('Milik Saya')
        ->assertDontSee('Milik Orang Lain');
});

it('sends buyers and administrators away from the publisher status page', function () {
    $this->actingAs(User::factory()->create())->get(route('publisher.status'))->assertRedirect(route('home'));
    $this->actingAs(User::factory()->admin()->create())->get(route('publisher.status'))->assertRedirect(route('admin.dashboard'));
});

it('requires authentication for the status page', function () {
    $this->get(route('publisher.status'))->assertRedirect(route('login'));
});
