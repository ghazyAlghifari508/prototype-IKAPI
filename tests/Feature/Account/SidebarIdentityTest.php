<?php

use App\Models\BuyerProfile;
use App\Models\User;
use App\Support\AvatarPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sidebarBuyer(array $profile = []): User
{
    $user = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti.aminah@example.test']);
    BuyerProfile::factory()->create(array_merge(['user_id' => $user->id, 'phone' => '081200000000', 'address' => null], $profile));

    return $user;
}

/** Every buyer page that shows the account sidebar and/or the header avatar. */
dataset('account pages', [
    'profil' => 'profile.show',
    'riwayat pesanan' => 'orders',
    'perpustakaan' => 'library',
    'riwayat ulasan' => 'reviews',
    'pengaturan akun' => 'profile.settings',
    'bantuan' => 'help',
]);

it('shows the built-in avatar the buyer chose on every account page', function (string $route) {
    $user = sidebarBuyer(['avatar_preset' => 'kucing']);
    $url = AvatarPresets::url('kucing');

    $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

    // header (always) and sidebar card both render the chosen avatar, never initials
    expect(substr_count($html, 'src="'.$url.'"'))->toBeGreaterThanOrEqual(2)
        ->and($html)->toContain('Siti Aminah')
        ->and($html)->toContain('siti.aminah@example.test')
        ->and($html)->not->toContain('ahmad.hidayat@literasi.id')
        ->and($html)->not->toContain('>AH<');
})->with('account pages');

it('shows the uploaded photo on every account page', function (string $route) {
    $user = sidebarBuyer(['avatar_path' => 'avatars/siti.jpg']);

    $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

    expect(substr_count($html, 'src="'.route('profile.avatar')))->toBeGreaterThanOrEqual(2);
})->with('account pages');

it('falls back to the real initials when the buyer has no avatar or photo', function (string $route) {
    $user = sidebarBuyer();

    $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

    expect($html)->toContain('>SA<')->and($html)->not->toContain('>AH<');

    // the profile page lists every built-in avatar in its picker; elsewhere none must appear
    if ($route !== 'profile.show') {
        expect($html)->not->toContain('assets/avatars/');
    }
})->with('account pages');

it('keeps the sidebar in step when the buyer switches from a photo to an avatar', function () {
    $user = sidebarBuyer(['avatar_path' => 'avatars/siti.jpg']);

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => 'Siti Aminah',
        'phone' => '081234567890',
        'avatar_preset' => 'beruang',
    ])->assertRedirect(route('profile.show'));

    $html = $this->actingAs($user->fresh())->get(route('orders'))->assertOk()->getContent();

    expect($html)->toContain(AvatarPresets::url('beruang'))
        ->and($html)->not->toContain(route('profile.avatar'));
});

it('does not emit the demo sync ids that a localStorage profile could overwrite', function (string $route) {
    $html = $this->actingAs(sidebarBuyer(['avatar_preset' => 'kelinci']))->get(route($route))->assertOk()->getContent();

    expect($html)->not->toContain('id="sidebar-user-name"')
        ->and($html)->not->toContain('id="sidebar-user-email"')
        ->and($html)->not->toContain('id="sidebar-avatar"')
        ->and($html)->not->toContain('id="header-avatar"');
})->with(['orders', 'library', 'reviews', 'profile.settings', 'help']);

it('really signs the buyer out from the sidebar instead of linking to the login page', function (string $route) {
    $html = $this->actingAs(sidebarBuyer())->get(route($route))->assertOk()->getContent();

    expect(substr_count($html, 'action="'.route('logout').'"'))->toBeGreaterThanOrEqual(2); // desktop sidebar + mobile menu

    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
})->with(['orders', 'library', 'reviews', 'profile.settings', 'help']);

it("never shows another buyer's avatar", function () {
    $other = sidebarBuyer(['avatar_preset' => 'harimau']);
    $me = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
    BuyerProfile::factory()->create(['user_id' => $me->id, 'avatar_preset' => 'burung-hantu', 'address' => null]);

    $html = $this->actingAs($me)->get(route('orders'))->assertOk()->getContent();

    expect($html)->toContain(AvatarPresets::url('burung-hantu'))
        ->and($html)->not->toContain(AvatarPresets::url('harimau'))
        ->and($html)->not->toContain('Siti Aminah')
        ->and($other->id)->not->toBe($me->id);
});
