<?php

use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bankAccountPublisherFixture(): array
{
    $user = User::factory()->publisher()->create();
    $profile = PublisherProfile::factory()->approved()->create(['user_id' => $user->id]);

    return [$user, $profile];
}

it('stores the first bank account as primary and demotes the previous one', function () {
    [$user, $profile] = bankAccountPublisherFixture();

    $this->actingAs($user)
        ->postJson(route('publisher.bank-accounts.store'), [
            'bank_name' => 'Bank Central Asia (BCA)',
            'account_number' => '5220394892',
            'account_holder' => 'PT Kiblat Buku Utama',
        ])
        ->assertOk()
        ->assertJsonPath('data.account.is_primary', true)
        ->assertJsonPath('data.account.number', '5220394892');

    $this->actingAs($user)
        ->postJson(route('publisher.bank-accounts.store'), [
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1300099887',
            'account_holder' => 'PT Kiblat Buku Utama',
            'is_primary' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.accounts.0.bank_name', 'Bank Mandiri')
        ->assertJsonPath('data.accounts.0.is_primary', true);

    expect($profile->bankAccounts()->where('is_primary', true)->count())->toBe(1)
        ->and($profile->bankAccounts()->where('bank_name', 'Bank Central Asia (BCA)')->firstOrFail()->is_primary)->toBeFalse();
});

it('updates and deletes an owned bank account, promoting a replacement primary', function () {
    [$user, $profile] = bankAccountPublisherFixture();

    $primary = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $profile->id,
        'is_primary' => true,
        'bank_name' => 'BCA',
    ]);
    $secondary = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $profile->id,
        'is_primary' => false,
        'bank_name' => 'Mandiri',
    ]);

    $this->actingAs($user)
        ->putJson(route('publisher.bank-accounts.update', ['bankAccount' => $secondary->id]), [
            'bank_name' => 'Bank Negara Indonesia',
            'account_number' => '0999888777',
            'account_holder' => 'PT Kiblat Buku Utama',
        ])
        ->assertOk()
        ->assertJsonPath('data.account.bank_name', 'Bank Negara Indonesia');

    $this->actingAs($user)
        ->deleteJson(route('publisher.bank-accounts.destroy', ['bankAccount' => $primary->id]))
        ->assertOk()
        ->assertJsonPath('data.accounts.0.is_primary', true)
        ->assertJsonPath('data.accounts.0.id', $secondary->id);

    expect(PublisherBankAccount::query()->whereKey($primary->id)->exists())->toBeFalse();
});

it('refuses another publisher bank account and invalid payloads', function () {
    [$user, $profile] = bankAccountPublisherFixture();
    [, $otherProfile] = bankAccountPublisherFixture();

    $foreign = PublisherBankAccount::factory()->create(['publisher_profile_id' => $otherProfile->id]);

    $this->actingAs($user)
        ->deleteJson(route('publisher.bank-accounts.destroy', ['bankAccount' => $foreign->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->postJson(route('publisher.bank-accounts.store'), [
            'bank_name' => '',
            'account_number' => '',
            'account_holder' => '',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bank_name', 'account_number', 'account_holder']);

    expect($profile->bankAccounts()->count())->toBe(0);
});

it('forbids buyers and guests from managing publisher bank accounts', function () {
    $this->postJson(route('publisher.bank-accounts.store'), [])->assertUnauthorized();

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)
        ->postJson(route('publisher.bank-accounts.store'), [])
        ->assertForbidden();
});
