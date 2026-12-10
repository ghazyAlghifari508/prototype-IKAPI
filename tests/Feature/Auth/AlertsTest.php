<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\IkapiMember;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Support\Http\FriendlyFormErrors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

const ALERT_PASSWORD = 'KataSandi123';

/** English fragments produced by Laravel's default validation messages: none may reach a person. */
function englishLeak(array $messages): array
{
    return array_values(array_filter($messages, fn (string $m) => preg_match('/\b(The|field|must|is required|invalid|should|may not)\b/i', $m) === 1));
}

/**
 * Flashed validation messages, whatever shape the session keeps them in (error bag object or plain array).
 *
 * @return list<string>
 */
function sessionErrors(?string $field = null): array
{
    $errors = session('errors');
    $bag = $errors instanceof ViewErrorBag ? $errors->getBag('default')->toArray() : (array) ($errors['default'] ?? []);

    if ($field !== null) {
        $bag = isset($bag[$field]) ? [$field => $bag[$field]] : [];
    }

    return collect($bag)->flatten()->values()->all();
}

function alertUser(string $role = 'buyer', string $status = 'active', string $email = 'pengguna@example.test'): User
{
    $user = User::factory()->create(['email' => $email, 'password' => ALERT_PASSWORD]);
    $user->forceFill(['role' => UserRole::from($role), 'status' => AccountStatus::from($status)])->save();

    return $user;
}

function loginAs(mixed $test, array $data, string $from = 'login')
{
    return $test->from(route($from))->post(route('login.store'), $data);
}

/* =====================================================================================
 | Login: field validation (buyer, publisher and administrator pages)
 ===================================================================================== */

it('explains blank and malformed login fields in Indonesian on every login page', function (string $portal) {
    $r = loginAs($this, ['email' => '', 'password' => '', 'portal' => $portal]);
    $r->assertSessionHasErrors(['email' => 'Alamat email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);

    loginAs($this, ['email' => 'bukan-email', 'password' => 'x', 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Format alamat email tidak valid.']);

    loginAs($this, ['email' => str_repeat('a', 252).'@x.id', 'password' => 'x', 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Alamat email maksimal 255 karakter.']);

    loginAs($this, ['email' => ['a@b.id'], 'password' => ['x'], 'portal' => $portal])->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
})->with(['buyer', 'publisher', 'admin']);

it('never shows an English validation message on login', function (string $portal) {
    $r = loginAs($this, ['portal' => $portal]);
    $messages = sessionErrors();

    expect($messages)->not->toBeEmpty()->and(englishLeak($messages))->toBe([]);
})->with(['buyer', 'publisher', 'admin']);

/* =====================================================================================
 | Login: wrong credentials, same message for unknown email and wrong password
 ===================================================================================== */

it('gives the same alert for an unknown email and a wrong password', function (string $portal) {
    alertUser();

    loginAs($this, ['email' => 'tidak.ada@example.test', 'password' => ALERT_PASSWORD, 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'SalahSalah1', 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

    $this->assertGuest();
})->with(['buyer', 'publisher', 'admin']);

it('keeps the typed email and never writes the password back into the form', function () {
    alertUser();

    $html = $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login.store'), ['email' => 'pengguna@example.test', 'password' => 'SalahSalah1'])
        ->assertOk()
        ->getContent();

    expect($html)->toContain('value="pengguna@example.test"')
        ->and($html)->not->toContain('SalahSalah1');
});

/* =====================================================================================
 | Login: what a person with the right password is told
 ===================================================================================== */

it('tells the owner that an inactive or suspended account cannot sign in', function (string $status, string $portal) {
    alertUser('buyer', $status);

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD, 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Akun kamu tidak aktif atau ditangguhkan. Hubungi administrator IKAPI untuk bantuan.']);

    // ...but a wrong password on the same account still gets the generic message (nothing about the account leaks)
    loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'SalahSalah1', 'portal' => $portal])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

    $this->assertGuest();
})->with([
    'inactive buyer' => ['inactive', 'buyer'],
    'suspended buyer' => ['suspended', 'buyer'],
    'inactive on publisher tab' => ['inactive', 'publisher'],
]);

it('explains an inactive administrator on the administrator page', function () {
    alertUser('admin', 'suspended');

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'admin'], 'admin.login')
        ->assertSessionHasErrors(['email' => 'Akun kamu tidak aktif atau ditangguhkan. Hubungi administrator IKAPI untuk bantuan.']);

    $this->assertGuest();
});

it('points a person to the right sign-in page when the account type does not match the tab', function (string $role, string $portal, string $expected) {
    alertUser($role);

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD, 'portal' => $portal])
        ->assertSessionHasErrors(['email' => $expected]);

    $this->assertGuest();
})->with([
    'publisher on buyer tab' => ['publisher', 'buyer', 'Akun ini terdaftar sebagai penerbit. Silakan pilih tab "Penerbit" untuk masuk.'],
    'buyer on publisher tab' => ['buyer', 'publisher', 'Akun ini terdaftar sebagai pembeli, bukan penerbit. Pilih tab "Pembeli" untuk masuk, atau daftar sebagai penerbit.'],
    'admin on buyer tab' => ['admin', 'buyer', 'Akun ini adalah akun administrator. Silakan masuk lewat halaman login administrator.'],
    'admin on publisher tab' => ['admin', 'publisher', 'Akun ini adalah akun administrator. Silakan masuk lewat halaman login administrator.'],
]);

it('does not reveal an account type with a wrong password on a mismatching tab', function () {
    alertUser('publisher');

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'SalahSalah1', 'portal' => 'buyer'])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
});

it('keeps the administrator page silent about why it refuses a non-administrator', function (string $role) {
    alertUser($role);

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'admin'], 'admin.login')
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

    $this->assertGuest();
})->with(['buyer', 'publisher']);

it('signs each kind of account in on the matching tab and lands on the right page', function () {
    alertUser('buyer', 'active', 'beli@example.test');
    loginAs($this, ['email' => 'beli@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'buyer'])->assertRedirect(route('library'));
    auth()->logout();

    $publisher = alertUser('publisher', 'active', 'terbit@example.test');
    PublisherProfile::factory()->create(['user_id' => $publisher->id, 'status' => 'pending']);
    loginAs($this, ['email' => 'terbit@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'publisher'])->assertRedirect(route('publisher.status'));
    auth()->logout();

    alertUser('admin', 'active', 'admin@example.test');
    loginAs($this, ['email' => 'admin@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'admin'], 'admin.login')->assertRedirect(route('admin.dashboard'));
});

it('ignores an unknown portal value and behaves as before', function () {
    alertUser('publisher');

    loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD, 'portal' => 'superuser'])->assertSessionHasNoErrors();
});

/* =====================================================================================
 | Login pages show the alerts
 ===================================================================================== */

it('renders the alert in the banner of the buyer and publisher login page', function () {
    alertUser();

    $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login.store'), ['email' => 'pengguna@example.test', 'password' => 'SalahSalah1', 'portal' => 'buyer'])
        ->assertOk()
        ->assertSee('Email atau kata sandi tidak sesuai.')
        ->assertSee('id="validation-banner"', false);
});

it('renders the alert in the feedback box of the administrator login page', function () {
    $html = $this->followingRedirects()
        ->from(route('admin.login'))
        ->post(route('login.store'), ['email' => 'x@example.test', 'password' => 'SalahSalah1', 'portal' => 'admin'])
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/id="feedback" class="mt-4 flex/')
        ->and($html)->toContain('Email atau kata sandi tidak sesuai.');
});

it('sends the tab with the login form', function () {
    $this->get(route('login'))->assertOk()->assertSee('name="portal" id="portal-field" value="buyer"', false);
    $this->get(route('login', ['role' => 'publisher']))->assertOk()->assertSee('name="portal" id="portal-field" value="publisher"', false);
    $this->get(route('admin.login'))->assertOk()->assertSee('<input type="hidden" name="portal" value="admin">', false);
});

it('loads the administrator login script outside the demo preview', function () {
    $entry = file_get_contents(base_path('resources/js/app.js'));
    $demoStart = strpos($entry, 'async function bootDemoPreview');
    $demoEnd = strpos($entry, "\n}\n", $demoStart);

    expect(substr($entry, 0, $demoStart))->toContain('./ikapi/p9/login.js')
        ->and(substr($entry, $demoStart, $demoEnd - $demoStart))->not->toContain('p9/login.js');
});

/* =====================================================================================
 | Too many attempts and expired pages become alerts, not error pages
 ===================================================================================== */

it('shows an alert instead of a 429 page after too many failed logins', function () {
    alertUser();

    foreach (range(1, 5) as $i) {
        loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'Salah'.$i.'Salah']);
    }

    $blocked = loginAs($this, ['email' => 'pengguna@example.test', 'password' => ALERT_PASSWORD]);

    $blocked->assertRedirect(route('login'))->assertSessionHas('error');
    expect(session('error'))->toMatch('/^Terlalu banyak percobaan\. Silakan coba lagi dalam \d+ (detik|menit)\.$/');
    $this->assertGuest(); // even the right password is refused while blocked

    $this->get(route('login'))->assertOk()->assertSee('Terlalu banyak percobaan')->assertSee('data-ikapi-flash="error"', false);
});

it('keeps the standard 429 for JSON clients', function () {
    alertUser();

    foreach (range(1, 5) as $i) {
        loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'Salah'.$i.'Salah']);
    }

    $this->postJson(route('login.store'), ['email' => 'pengguna@example.test', 'password' => 'x'])->assertStatus(429);
});

it('returns the blocked visitor to the administrator page they came from', function () {
    foreach (range(1, 5) as $i) {
        loginAs($this, ['email' => 'admin@example.test', 'password' => 'Salah'.$i.'Salah', 'portal' => 'admin'], 'admin.login');
    }

    loginAs($this, ['email' => 'admin@example.test', 'password' => 'x', 'portal' => 'admin'], 'admin.login')
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('error');
});

it('shows an alert on the registration page when registrations are throttled', function () {
    foreach (range(1, 10) as $i) {
        $this->from(route('register'))->post(route('register.store'), ['name' => '', '_form' => 'buyer']);
    }

    $this->from(route('register'))->post(route('register.store'), ['name' => '', '_form' => 'buyer'])
        ->assertRedirect(route('register'))
        ->assertSessionHas('error');
});

it('turns an expired page (419) into an alert that keeps what was typed but not the password', function () {
    Route::middleware('web')->post('/__csrf-expired', fn () => throw new TokenMismatchException);

    $this->from(route('login'))
        ->post('/__csrf-expired', ['email' => 'pengguna@example.test', 'password' => 'RahasiaBanget1'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Sesi halaman sudah berakhir. Silakan ulangi.')
        ->assertSessionHasInput('email', 'pengguna@example.test')
        ->assertSessionMissing('_old_input.password');
});

it('formats the wait time in seconds and minutes', function () {
    $e = new ThrottleRequestsException('x', null, ['Retry-After' => 45]);
    $request = Request::create('/masuk', 'POST');
    $request->setLaravelSession(app('session.store'));

    expect(FriendlyFormErrors::render($e, $request)->getSession()->get('error'))->toBe('Terlalu banyak percobaan. Silakan coba lagi dalam 45 detik.');

    $e = new ThrottleRequestsException('x', null, ['Retry-After' => 130]);

    expect(FriendlyFormErrors::render($e, $request)->getSession()->get('error'))->toBe('Terlalu banyak percobaan. Silakan coba lagi dalam 3 menit.');
});

/* =====================================================================================
 | Registration alerts (buyer and publisher)
 ===================================================================================== */

function buyerForm(array $o = []): array
{
    return array_merge(['_form' => 'buyer', 'name' => 'Ahmad Hidayat', 'email' => 'baru@example.test', 'phone' => '081234567890', 'password' => ALERT_PASSWORD, 'password_confirmation' => ALERT_PASSWORD, 'terms' => '1'], $o);
}

function publisherForm(array $o = []): array
{
    return array_merge([
        '_form' => 'publisher', 'publisher_name' => 'Penerbit Nusantara', 'ikapi_member_number' => '042/JBA/2018',
        'address' => 'Jl. Cinambo No. 135, Bandung 40294', 'pic_name' => 'Asep Sunandar', 'email' => 'redaksi@example.test',
        'phone' => '022-7834112', 'password' => ALERT_PASSWORD, 'password_confirmation' => ALERT_PASSWORD, 'terms' => '1',
    ], $o);
}

it('lists a clear Indonesian message for every missing buyer field', function () {
    $this->from(route('register'))->post(route('register.store'), ['_form' => 'buyer'])
        ->assertSessionHasErrors(['name', 'email', 'phone', 'password', 'terms']);

    $messages = sessionErrors();

    expect(englishLeak($messages))->toBe([])
        ->and($messages)->toContain('Persetujuan ketentuan wajib dicentang.')
        ->and($messages)->toContain('Kata sandi wajib diisi.');
});

it('lists a clear Indonesian message for every missing publisher field', function () {
    $this->from(route('register'))->post(route('register.publisher.store'), ['_form' => 'publisher'])
        ->assertSessionHasErrors(['publisher_name', 'ikapi_member_number', 'address', 'pic_name', 'email', 'phone', 'password', 'terms']);

    expect(englishLeak(sessionErrors()))->toBe([]);
});

it('explains buyer registration mistakes', function (array $override, string $field, string $message) {
    User::factory()->create(['email' => 'sudah@example.test']);

    $this->from(route('register'))->post(route('register.store'), buyerForm($override))->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
})->with([
    'email taken' => [['email' => 'sudah@example.test'], 'email', 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.'],
    'email taken, other case' => [['email' => 'SUDAH@Example.TEST'], 'email', 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.'],
    'bad email' => [['email' => 'bukan-email'], 'email', 'Masukkan format email yang benar.'],
    'password too short' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password', 'Kata sandi minimal 8 karakter.'],
    'password without digits' => [['password' => 'HurufSajaYa', 'password_confirmation' => 'HurufSajaYa'], 'password', 'Kata sandi harus mengandung angka.'],
    'password without letters' => [['password' => '1234567890', 'password_confirmation' => '1234567890'], 'password', 'Kata sandi harus mengandung huruf.'],
    'confirmation differs' => [['password_confirmation' => 'BedaSekali9'], 'password', 'Konfirmasi kata sandi tidak sama.'],
    'terms unchecked' => [['terms' => null], 'terms', 'Persetujuan ketentuan wajib dicentang.'],
]);

it('explains publisher registration mistakes', function (array $override, string $field) {
    IkapiMember::factory()->create(['member_number' => '042/JBA/2018']);
    $claimed = IkapiMember::factory()->create(['member_number' => '099/JBA/2020']);
    $owner = User::factory()->create();
    PublisherProfile::factory()->create(['user_id' => $owner->id, 'ikapi_member_number' => $claimed->member_number]);
    User::factory()->create(['email' => 'sudah@example.test']);

    $r = $this->from(route('register'))->post(route('register.publisher.store'), publisherForm($override))->assertSessionHasErrors($field);

    expect(englishLeak(sessionErrors()))->toBe([])
        ->and((sessionErrors($field)[0] ?? ''))->not->toBe('');
    $this->assertGuest();
})->with([
    'member number not in registry' => [['ikapi_member_number' => '999/XXX/1999'], 'ikapi_member_number'],
    'member number already used' => [['ikapi_member_number' => '099/JBA/2020'], 'ikapi_member_number'],
    'email taken' => [['email' => 'sudah@example.test'], 'email'],
    'bad phone' => [['phone' => 'abc'], 'phone'],
    'weak password' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'password'],
    'terms unchecked' => [['terms' => null], 'terms'],
]);

it('shows the registration alerts on the page, in the right form', function () {
    $html = $this->followingRedirects()
        ->from(route('register'))
        ->post(route('register.store'), buyerForm(['email' => 'bukan-email']))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Masukkan format email yang benar.')
        ->and($html)->toMatch('/id="validation-banner" class="flex/')
        ->and($html)->toContain('value="bukan-email"')
        ->and($html)->not->toContain(ALERT_PASSWORD);
});

it('registers with no alert when everything is right', function () {
    $this->from(route('register'))->post(route('register.store'), buyerForm())->assertSessionHasNoErrors()->assertRedirect(route('onboarding'));
});

/* =====================================================================================
 | Recovery forms speak Indonesian too
 ===================================================================================== */

it('keeps the forgot and reset password forms free of English messages', function () {
    $this->from(route('password.request'))->post(route('password.email'), ['email' => ''])->assertSessionHasErrors('email');
    expect(englishLeak(sessionErrors()))->toBe([]);

    $this->from(route('password.request'))->post(route('password.update'), [])->assertSessionHasErrors(['token', 'email', 'password']);
    expect(englishLeak(sessionErrors()))->toBe([]);
});

it('never sends a blocked visitor to a foreign site named in the Referer header', function () {
    alertUser();

    foreach (range(1, 5) as $i) {
        loginAs($this, ['email' => 'pengguna@example.test', 'password' => 'Salah'.$i.'Salah']);
    }

    $this->withHeaders(['Referer' => 'https://jahat.example.org/halaman'])
        ->post(route('login.store'), ['email' => 'pengguna@example.test', 'password' => 'x'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});
