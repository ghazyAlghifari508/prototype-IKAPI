<?php

use App\Enums\UserRole;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders guest navigation without an authenticated identity', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Masuk')
        ->assertSee('Daftar')
        ->assertDontSee('action="'.route('logout').'"', false)
        ->assertDontSee('id="header-user-name"', false)
        ->assertSee('"authenticated":false', false);
});

it('renders the real buyer identity, hides demo-sync ids and uses the B6 logout form', function () {
    $buyer = User::factory()->create([
        'name' => 'Nama Nyata Buyer',
        'email' => 'buyer.layout@example.test',
        'role' => UserRole::Buyer,
        'status' => 'active',
    ]);

    $this->actingAs($buyer)
        ->get('/')
        ->assertOk()
        ->assertSee('Nama Nyata Buyer')
        ->assertSee('buyer.layout@example.test')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('"authenticated":true', false)
        ->assertDontSee('id="header-user-name"', false)
        ->assertDontSee('id="dropdown-user-email"', false);
});

it('logs out through the shared B6 endpoint', function () {
    $buyer = User::factory()->create([
        'name' => 'Logout Buyer',
        'email' => 'buyer.logout@example.test',
        'role' => UserRole::Buyer,
        'status' => 'active',
    ]);

    $this->actingAs($buyer)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('renders the real publisher account block inside the publisher shell', function () {
    $user = User::factory()->create([
        'name' => 'PIC Penerbit',
        'email' => 'publisher.layout@example.test',
        'role' => UserRole::Publisher,
        'status' => 'active',
    ]);
    PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Layout Nyata',
        'slug' => 'penerbit-layout-nyata',
    ]);

    $this->actingAs($user)
        ->get('/penerbit')
        ->assertOk()
        ->assertSee('Penerbit Layout Nyata')
        ->assertSee('publisher.layout@example.test')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('"role":"publisher"', false);
});

it('renders the real administrator account block inside the admin shell', function () {
    $admin = User::factory()->create([
        'name' => 'Administrator Nyata',
        'email' => 'admin.layout@example.test',
        'role' => UserRole::Admin,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Administrator Nyata')
        ->assertSee('admin.layout@example.test')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('"role":"admin"', false);
});
