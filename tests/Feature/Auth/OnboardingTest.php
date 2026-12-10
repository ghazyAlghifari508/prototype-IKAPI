<?php

use App\Enums\Gender;
use App\Models\BuyerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function onboardingPayload(array $overrides = []): array
{
    return array_merge([
        'gender' => 'female',
        'categories' => ['sastra', 'sains'],
        'styles' => ['naratif'],
        'duration' => '15-30',
    ], $overrides);
}

it('redirects guests away from the onboarding wizard', function () {
    $this->get(route('onboarding'))->assertRedirect(route('login'));
    $this->post(route('onboarding.store'), onboardingPayload())->assertRedirect(route('login'));
});

it('shows the wizard with both gender choices for a buyer', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('onboarding'))
        ->assertOk()
        ->assertSee('Pilih jenis kelamin')
        ->assertSee('Laki-laki')
        ->assertSee('Perempuan')
        ->assertSee('action="'.route('onboarding.store').'"', false);
});

it('saves gender and reading preferences on the own profile and continues to the home page', function () {
    $user = User::factory()->create(['name' => 'Siti Nurhaliza']);
    BuyerProfile::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('onboarding.store'), onboardingPayload())
        ->assertRedirect(route('home'))
        ->assertSessionHas('status');

    $profile = $user->fresh()->buyerProfile;

    expect($profile->gender)->toBe(Gender::Female)
        ->and($profile->reading_preferences)->toBe([
            'categories' => ['sastra', 'sains'],
            'styles' => ['naratif'],
            'duration' => '15-30',
        ])
        ->and($profile->hasCompletedOnboarding())->toBeTrue();
});

it('welcomes the buyer with an alert on the home page after onboarding', function () {
    $user = User::factory()->create(['name' => 'Siti Nurhaliza']);

    $this->actingAs($user)
        ->followingRedirects()
        ->post(route('onboarding.store'), onboardingPayload(['gender' => 'male']))
        ->assertOk()
        ->assertSee('Selamat datang, Siti!')
        ->assertSee('data-ikapi-flash="success"', false);
});

it('creates the buyer profile when the account has none yet', function () {
    $user = User::factory()->create();

    expect($user->buyerProfile)->toBeNull();

    $this->actingAs($user)->post(route('onboarding.store'), onboardingPayload(['gender' => 'male']))
        ->assertRedirect(route('home'));

    expect($user->fresh()->buyerProfile->gender)->toBe(Gender::Male);
});

it('lets the buyer skip the reading preferences but not the gender', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['gender' => 'male'])
        ->assertRedirect(route('home'));

    $profile = $user->fresh()->buyerProfile;
    expect($profile->gender)->toBe(Gender::Male)
        ->and($profile->reading_preferences)->toBe(['categories' => [], 'styles' => [], 'duration' => null])
        ->and($profile->hasCompletedOnboarding())->toBeTrue();
});

it('requires a valid gender and known preference options', function (array $override, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('onboarding'))
        ->post(route('onboarding.store'), onboardingPayload($override))
        ->assertRedirect(route('onboarding'))
        ->assertSessionHasErrors($field);

    expect($user->fresh()->buyerProfile)->toBeNull();
})->with([
    'missing gender' => [['gender' => ''], 'gender'],
    'unknown gender' => [['gender' => 'other'], 'gender'],
    'unknown category' => [['categories' => ['bukan-kategori']], 'categories.0'],
    'unknown style' => [['styles' => ['aneh']], 'styles.0'],
    'unknown duration' => [['duration' => '99 jam'], 'duration'],
]);

it('shows the server error on the wizard and keeps the answers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('onboarding'))
        ->post(route('onboarding.store'), onboardingPayload(['gender' => '']));

    $this->actingAs($user)->get(route('onboarding'))
        ->assertOk()
        ->assertSee('Pilih jenis kelamin terlebih dahulu.')
        ->assertSee('role="alert"', false);
});

it('keeps non-buyers out of the buyer wizard', function () {
    $publisher = User::factory()->publisher()->create();

    $this->actingAs($publisher)->get(route('onboarding'))->assertRedirect(route('publisher.status'));
    $this->actingAs($publisher)->post(route('onboarding.store'), onboardingPayload())->assertRedirect(route('publisher.status'));

    expect($publisher->fresh()->buyerProfile)->toBeNull();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('onboarding'))->assertRedirect(route('admin.dashboard'));
});
