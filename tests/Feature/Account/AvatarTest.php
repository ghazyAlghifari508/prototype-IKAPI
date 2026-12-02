<?php

use App\Models\BuyerProfile;
use App\Models\User;
use App\Support\AvatarPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function avatarBuyer(array $profile = []): User
{
    $user = User::factory()->create(['name' => 'Ahmad Hidayat']);
    BuyerProfile::factory()->create(array_merge(['user_id' => $user->id, 'phone' => '081200000000', 'address' => null], $profile));

    return $user;
}

function avatarProfilePayload(array $overrides = []): array
{
    return array_merge(['name' => 'Ahmad Hidayat', 'phone' => '081234567890'], $overrides);
}

it('ships an image file for every built-in avatar', function () {
    foreach (AvatarPresets::keys() as $key) {
        expect(public_path('assets/avatars/'.$key.'.png'))->toBeFile();
    }

    expect(AvatarPresets::keys())->toHaveCount(11);
});

it('offers the avatars in the onboarding wizard and saves the chosen one', function () {
    $user = avatarBuyer();

    $this->actingAs($user)
        ->get(route('onboarding'))
        ->assertOk()
        ->assertSee('Pilih avatar kamu')
        ->assertSee('name="avatar_preset" value="kucing"', false)
        ->assertSee('Langkah 1 dari 5');

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['gender' => 'female', 'avatar_preset' => 'kucing'])
        ->assertRedirect(route('home'));

    expect($user->fresh()->buyerProfile->avatar_preset)->toBe('kucing');
});

it('treats the onboarding avatar as optional', function () {
    $user = avatarBuyer();

    $this->actingAs($user)->post(route('onboarding.store'), ['gender' => 'male'])->assertRedirect(route('home'));

    expect($user->fresh()->buyerProfile->avatar_preset)->toBeNull();
});

it('rejects an unknown avatar key in onboarding and in the profile', function () {
    $user = avatarBuyer();

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['gender' => 'male', 'avatar_preset' => '../../etc/passwd'])
        ->assertSessionHasErrors('avatar_preset');

    $this->actingAs($user)
        ->put(route('profile.update'), avatarProfilePayload(['avatar_preset' => 'tidak-ada']))
        ->assertSessionHasErrors('avatar_preset');

    expect($user->fresh()->buyerProfile->avatar_preset)->toBeNull();
});

it('lets a buyer pick an avatar in the profile, replacing an uploaded photo', function () {
    Storage::fake('local');
    Storage::disk('local')->put('avatars/old.jpg', 'x');
    $user = avatarBuyer(['avatar_path' => 'avatars/old.jpg']);

    $this->actingAs($user)
        ->put(route('profile.update'), avatarProfilePayload(['avatar_preset' => 'harimau']))
        ->assertRedirect(route('profile.show'));

    $profile = $user->fresh()->buyerProfile;

    expect($profile->avatar_preset)->toBe('harimau')
        ->and($profile->avatar_path)->toBeNull()
        ->and($profile->avatarUrl())->toBe(AvatarPresets::url('harimau'));
    Storage::disk('local')->assertMissing('avatars/old.jpg');
});

it('replaces a chosen avatar when a photo is uploaded', function () {
    Storage::fake('local');
    $user = avatarBuyer(['avatar_preset' => 'beruang']);

    $this->actingAs($user)
        ->put(route('profile.update'), avatarProfilePayload([
            'avatar' => UploadedFile::fake()->image('foto.png', 200, 200),
            'avatar_preset' => 'beruang', // stale radio value must not win over a real upload
        ]))
        ->assertRedirect(route('profile.show'));

    $profile = $user->fresh()->buyerProfile;

    expect($profile->avatar_preset)->toBeNull()
        ->and($profile->avatar_path)->not->toBeNull();
    Storage::disk('local')->assertExists($profile->avatar_path);
});

it('removes both the upload and the chosen avatar on request', function () {
    Storage::fake('local');
    $user = avatarBuyer(['avatar_preset' => 'kelinci']);

    $this->actingAs($user)
        ->put(route('profile.update'), avatarProfilePayload(['remove_avatar' => '1']))
        ->assertRedirect(route('profile.show'));

    $profile = $user->fresh()->buyerProfile;

    expect($profile->avatar_preset)->toBeNull()->and($profile->avatarUrl())->toBeNull();
});

it('keeps the chosen avatar when the profile is saved without touching it', function () {
    $user = avatarBuyer(['avatar_preset' => 'kelinci']);

    $this->actingAs($user)
        ->put(route('profile.update'), avatarProfilePayload())
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->buyerProfile->avatar_preset)->toBe('kelinci');
});

it('shows the picker with the saved avatar checked and uses it in the header', function () {
    $user = avatarBuyer(['avatar_preset' => 'burung-hantu']);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Atau pilih avatar')
        ->assertSee('name="avatar_preset" value="burung-hantu"', false)
        ->assertSee(AvatarPresets::url('burung-hantu'), false);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('<img src="'.AvatarPresets::url('burung-hantu').'" alt="" class="w-full h-full object-cover">', false);
});

it('does not serve a private photo route for a preset-only profile', function () {
    $user = avatarBuyer(['avatar_preset' => 'kucing']);

    $this->actingAs($user)->get(route('profile.avatar'))->assertNotFound();
});

it('turns the avatar chosen in onboarding into the profile photo everywhere it is shown', function () {
    $user = avatarBuyer();
    $url = AvatarPresets::url('kucing');

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['gender' => 'female', 'avatar_preset' => 'kucing'])
        ->assertRedirect(route('home'));

    $html = $this->actingAs($user->fresh())->get(route('profile.show'))->assertOk()->getContent();

    // header, sidebar card and the "Foto Profil" block all render the chosen avatar instead of initials
    expect(substr_count($html, 'src="'.$url.'"'))->toBeGreaterThanOrEqual(3)
        ->and($html)->toMatch('/id="form-avatar"[^>]*>\s*<img src="'.preg_quote($url, '/').'"/')
        ->and($html)->toMatch('/id="sidebar-avatar"[^>]*>\s*<img src="'.preg_quote($url, '/').'"/')
        ->and($html)->not->toContain('id="form-avatar-initials"');
});
