<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('serves the login page with a csrf-protected form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('name="_token"', false)
        ->assertSee('action="'.route('login.store').'"', false);
});

it('authenticates an active buyer and redirects to the library', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $response = $this->post(route('login.store'), [
        'email' => mb_strtoupper($user->email),
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('library'));
    $this->assertAuthenticatedAs($user);
});

it('honours remember me with the framework recaller cookie', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('library'));
    $response->assertCookie(Auth::guard('web')->getRecallerName());
    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials without creating a session', function (array $payload) {
    User::factory()->create(['email' => 'known@test.local', 'password' => 'secret-password']);

    $response = $this->from(route('login'))->post(route('login.store'), $payload);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors();
    $this->assertGuest();
})->with([
    'unknown identifier' => [['email' => 'unknown@test.local', 'password' => 'secret-password']],
    'wrong password' => [['email' => 'known@test.local', 'password' => 'wrong-password']],
    'missing email' => [['password' => 'secret-password']],
    'missing password' => [['email' => 'known@test.local']],
    'malformed email' => [['email' => 'not-an-email', 'password' => 'secret-password']],
]);

it('does not reveal whether the account exists', function () {
    User::factory()->create(['email' => 'known@test.local', 'password' => 'secret-password']);

    $unknown = $this->from(route('login'))->post(route('login.store'), ['email' => 'unknown@test.local', 'password' => 'secret-password']);
    $wrong = $this->from(route('login'))->post(route('login.store'), ['email' => 'known@test.local', 'password' => 'wrong-password']);

    $unknown->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
    $wrong->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
});

it('blocks inactive and suspended accounts', function (string $status) {
    $user = User::factory()->create(['password' => 'secret-password']);
    DB::table('users')->where('id', $user->id)->update(['status' => $status]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['inactive', 'suspended']);

it('lets a pending publisher sign in but lands on the status page', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    DB::table('users')->where('id', $user->id)->update(['role' => UserRole::Publisher->value]);
    DB::table('publisher_profiles')->insert([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Menunggu',
        'slug' => 'penerbit-menunggu',
        'status' => 'pending',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('publisher.status'));
    $this->assertAuthenticatedAs($user->fresh());
});

it('sends an approved publisher to the publisher dashboard', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    DB::table('users')->where('id', $user->id)->update(['role' => UserRole::Publisher->value]);
    DB::table('publisher_profiles')->insert([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Disetujui',
        'slug' => 'penerbit-disetujui',
        'status' => 'approved',
        'approved_at' => now(),
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect(route('publisher.dashboard'));

    $this->assertAuthenticatedAs($user->fresh());
});

it('requires the persisted administrator role for the admin portal context', function (string $role) {
    $user = User::factory()->create(['password' => 'secret-password']);
    DB::table('users')->where('id', $user->id)->update(['role' => $role]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
        'portal' => 'admin',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['buyer', 'publisher']);

it('authenticates an administrator through the admin portal context', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    DB::table('users')->where('id', $user->id)->update(['role' => UserRole::Admin->value]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
        'portal' => 'admin',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($user->fresh());
});

it('ignores browser supplied roles and parameters', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
        'role' => 'admin',
        'status' => 'inactive',
        'user_id' => 999999,
    ])->assertRedirect(route('library'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->role)->toBe(UserRole::Buyer);
});

it('only redirects to safe, role-compatible destinations', function () {
    $buyer = User::factory()->create(['password' => 'secret-password']);

    $this->post(route('login.store'), [
        'email' => $buyer->email,
        'password' => 'secret-password',
        'next' => '/keranjang',
    ])->assertRedirect('/keranjang');
    $this->post(route('logout'));

    foreach (['https://evil.example', '//evil.example', '/admin', '/penerbit', '/\\evil.example'] as $unsafe) {
        $this->post(route('login.store'), [
            'email' => $buyer->email,
            'password' => 'secret-password',
            'next' => $unsafe,
        ])->assertRedirect(route('library'));
        $this->post(route('logout'));
        $this->travel(61)->seconds();
    }
});

it('does not let a guest authenticate by posting a user id', function () {
    $victim = User::factory()->create();

    $this->from(route('login'))->post(route('login.store'), [
        'user_id' => $victim->id,
        'email' => '',
        'password' => '',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});
