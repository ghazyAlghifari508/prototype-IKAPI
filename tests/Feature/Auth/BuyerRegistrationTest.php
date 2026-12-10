<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buyerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ahmad Hidayat',
        'email' => 'ahmad@example.test',
        'phone' => '0812-3456-7890',
        'password' => 'Sandi12345',
        'password_confirmation' => 'Sandi12345',
        'terms' => '1',
        '_form' => 'buyer',
    ], $overrides);
}

it('serves the registration page with csrf protected buyer and publisher forms', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('action="'.route('register.store').'"', false)
        ->assertSee('action="'.route('register.publisher.store').'"', false)
        ->assertSee('name="_token"', false);
});

it('registers an active buyer, creates the profile, signs in and continues to onboarding', function () {
    $response = $this->post(route('register.store'), buyerPayload());

    $response->assertRedirect(route('onboarding'))
        ->assertSessionHas('status');

    $user = User::query()->where('email', 'ahmad@example.test')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(AccountStatus::Active)
        ->and($user->name)->toBe('Ahmad Hidayat')
        ->and(Hash::check('Sandi12345', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('Sandi12345')
        ->and($user->buyerProfile)->not->toBeNull()
        ->and($user->buyerProfile->phone)->toBe('081234567890')
        ->and($user->buyerProfile->hasCompletedOnboarding())->toBeFalse();
});

it('shows the success alert on the onboarding page right after registering', function () {
    $this->followingRedirects()
        ->post(route('register.store'), buyerPayload())
        ->assertOk()
        ->assertSee('Akun berhasil dibuat')
        ->assertSee('data-ikapi-flash="success"', false);
});

it('normalises the email and never trusts a browser supplied role or status', function () {
    $this->post(route('register.store'), buyerPayload([
        'email' => '  Mixed.Case@Example.TEST ',
        'role' => 'admin',
        'status' => 'suspended',
        'email_verified_at' => now()->toDateTimeString(),
    ]))->assertRedirect(route('onboarding'));

    $user = User::query()->where('email', 'mixed.case@example.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Buyer)
        ->and($user->status)->toBe(AccountStatus::Active)
        ->and($user->email_verified_at)->toBeNull();
});

it('rejects invalid registrations with Indonesian messages and creates nothing', function (array $override, string $field, string $message) {
    $this->from(route('register'))
        ->post(route('register.store'), buyerPayload($override))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name', 'Nama lengkap wajib diisi.'],
    'name too short' => [['name' => 'A'], 'name', 'Nama lengkap minimal 2 karakter.'],
    'invalid email' => [['email' => 'bukan-email'], 'email', 'Masukkan format email yang benar.'],
    'missing phone' => [['phone' => ''], 'phone', 'Nomor WhatsApp / HP wajib diisi.'],
    'invalid phone' => [['phone' => '12345'], 'phone', 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.'],
    'short password' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password', 'Kata sandi minimal 8 karakter.'],
    'password without digits' => [['password' => 'HurufSaja', 'password_confirmation' => 'HurufSaja'], 'password', 'Kata sandi harus mengandung angka.'],
    'password without letters' => [['password' => '12345678', 'password_confirmation' => '12345678'], 'password', 'Kata sandi harus mengandung huruf.'],
    'password mismatch' => [['password_confirmation' => 'Berbeda12345'], 'password', 'Konfirmasi kata sandi tidak sama.'],
    'terms not accepted' => [['terms' => '0'], 'terms', 'Persetujuan ketentuan wajib dicentang.'],
]);

it('rejects a duplicate email regardless of letter case', function () {
    User::factory()->create(['email' => 'sudah@example.test']);

    $this->from(route('register'))
        ->post(route('register.store'), buyerPayload(['email' => 'SUDAH@example.test']))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.']);

    expect(User::query()->where('email', 'sudah@example.test')->count())->toBe(1);
});

it('keeps previously typed values but never flashes the passwords back', function () {
    $this->from(route('register'))->post(route('register.store'), buyerPayload(['phone' => '123']));

    $page = $this->get(route('register'))->assertOk();

    $page->assertSee('value="Ahmad Hidayat"', false)
        ->assertSee('value="ahmad@example.test"', false)
        ->assertDontSee('Sandi12345');
});

it('does not let an authenticated user submit the registration form again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('register.store'), buyerPayload(['email' => 'lain@example.test']))
        ->assertRedirect();

    expect(User::query()->where('email', 'lain@example.test')->exists())->toBeFalse();
});

it('keeps csrf protection and throttling on every state changing account route', function () {
    $groups = app(Kernel::class)->getMiddlewareGroups();

    expect($groups['web'])->toContain(PreventRequestForgery::class);

    foreach (['register.store' => 'POST', 'register.publisher.store' => 'POST', 'onboarding.store' => 'POST', 'profile.update' => 'PUT'] as $name => $method) {
        $route = app('router')->getRoutes()->getByName($name);

        expect($route->methods())->toContain($method)
            ->and($route->gatherMiddleware())->toContain('web');
    }

    expect(app('router')->getRoutes()->getByName('register.store')->gatherMiddleware())->toContain('guest', 'throttle:register')
        ->and(app('router')->getRoutes()->getByName('register.publisher.store')->gatherMiddleware())->toContain('guest', 'throttle:register');
});
