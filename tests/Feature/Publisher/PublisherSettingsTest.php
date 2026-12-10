<?php

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publisherSettingsFixture(): array
{
    $user = User::factory()->publisher()->create(['email' => 'redaksi@penerbit.test']);

    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'PT Kiblat Buku Utama',
        'slug' => 'pt-kiblat-buku-utama',
        'pic_name' => 'H. Asep Ridwan, M.Hum',
        'phone' => '081221458890',
        'address' => 'Jl. Lengkong Besar No. 127, Bandung',
        'ikapi_member_number' => '041/JBA/2020',
    ]);

    return [$user, $profile];
}

it('renders the real publisher profile and its payout accounts', function () {
    [$user, $profile] = publisherSettingsFixture();

    $primary = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $profile->id,
        'bank_name' => 'Bank Central Asia (BCA)',
        'account_number' => '5220394892',
        'account_holder' => 'PT Kiblat Buku Utama',
        'is_primary' => true,
    ]);
    $secondary = PublisherBankAccount::factory()->create([
        'publisher_profile_id' => $profile->id,
        'bank_name' => 'Bank Mandiri',
        'account_number' => '1370099887',
        'account_holder' => 'PT Kiblat Buku Utama',
        'is_primary' => false,
    ]);

    $this->actingAs($user)
        ->get(route('publisher.settings'))
        ->assertOk()
        ->assertViewIs('publisher.settings')
        ->assertViewHas('portal', function (array $portal) use ($primary, $secondary): bool {
            expect($portal['serverBacked'])->toBeTrue()
                ->and($portal['profile'])->toBe([
                    'name' => 'PT Kiblat Buku Utama',
                    'pic' => 'H. Asep Ridwan, M.Hum',
                    'phone' => '081221458890',
                    'address' => 'Jl. Lengkong Besar No. 127, Bandung',
                    'member' => '041/JBA/2020',
                    'email' => 'redaksi@penerbit.test',
                ])
                ->and($portal['accounts'])->toHaveCount(2)
                ->and($portal['accounts'][0]['id'])->toBe($primary->id)
                ->and($portal['accounts'][0]['is_primary'])->toBeTrue()
                ->and($portal['accounts'][0]['bank_name'])->toBe('Bank Central Asia (BCA)')
                ->and($portal['accounts'][0]['number'])->toBe('5220394892')
                ->and($portal['accounts'][0]['holder'])->toBe('PT Kiblat Buku Utama')
                ->and($portal['accounts'][1]['id'])->toBe($secondary->id)
                ->and($portal['accounts'][1]['is_primary'])->toBeFalse()
                ->and($portal['endpoints']['update'])->toBe(route('publisher.settings.update'))
                ->and($portal['endpoints']['bankStore'])->toBe(route('publisher.bank-accounts.store'))
                ->and($portal['endpoints']['bankUpdate'])->toContain('__ID__');

            return true;
        });
});

it('renders the empty payout state for a publisher without bank accounts', function () {
    [$user, $profile] = publisherSettingsFixture();
    $profile->forceFill(['ikapi_member_number' => null])->save();

    $this->actingAs($user)
        ->get(route('publisher.settings'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal): bool {
            expect($portal['accounts'])->toBe([])
                ->and($portal['profile']['member'])->toBe('')
                ->and($portal['profile']['name'])->toBe('PT Kiblat Buku Utama');

            return true;
        });
});

it('persists the editable publisher fields and ignores injected attributes', function () {
    [$user, $profile] = publisherSettingsFixture();

    $this->actingAs($user)
        ->putJson(route('publisher.settings.update'), [
            'publisher_name' => 'CV Aksara Baru',
            'pic_name' => 'Dewi Lestari',
            'phone' => '+62 812-2145-8899',
            'address' => 'Jl. Merdeka No. 42, Bandung',
            'ikapi_member_number' => ' 099/JBA/2021 ',
            'status' => 'pending',
            'role' => 'admin',
            'slug' => 'diganti-selundupan',
            'approved_at' => '2020-01-01 00:00:00',
            'email' => 'diselundupkan@penerbit.test',
            'user_id' => 999,
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.profile.name', 'CV Aksara Baru')
        ->assertJsonPath('data.profile.pic', 'Dewi Lestari')
        ->assertJsonPath('data.profile.phone', '+6281221458899')
        ->assertJsonPath('data.profile.address', 'Jl. Merdeka No. 42, Bandung')
        ->assertJsonPath('data.profile.member', '099/JBA/2021')
        ->assertJsonPath('data.profile.email', 'redaksi@penerbit.test');

    $profile->refresh();

    expect($profile->publisher_name)->toBe('CV Aksara Baru')
        ->and($profile->pic_name)->toBe('Dewi Lestari')
        ->and($profile->phone)->toBe('+6281221458899')
        ->and($profile->address)->toBe('Jl. Merdeka No. 42, Bandung')
        ->and($profile->ikapi_member_number)->toBe('099/JBA/2021')
        ->and($profile->slug)->toBe('pt-kiblat-buku-utama')
        ->and($profile->status)->toBe(PublisherStatus::Approved)
        ->and($profile->user_id)->toBe($user->id)
        ->and($profile->user->role)->toBe(UserRole::Publisher)
        ->and($profile->user->email)->toBe('redaksi@penerbit.test');
});

it('rejects an invalid phone number and unknown profile payloads', function () {
    [$user, $profile] = publisherSettingsFixture();
    $before = $profile->only(['publisher_name', 'pic_name', 'phone', 'address']);

    $this->actingAs($user)
        ->putJson(route('publisher.settings.update'), [
            'publisher_name' => '',
            'pic_name' => 'Dewi Lestari',
            'phone' => 'bukan-nomor',
            'address' => 'Jl. Merdeka No. 42, Bandung',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['publisher_name', 'phone']);

    expect($profile->refresh()->only(['publisher_name', 'pic_name', 'phone', 'address']))->toBe($before);
});

it('rejects an IKAPI member number owned by another publisher but keeps its own', function () {
    [$user, $profile] = publisherSettingsFixture();

    PublisherProfile::factory()->approved()->create(['ikapi_member_number' => '099/JBA/2021']);

    $this->actingAs($user)
        ->putJson(route('publisher.settings.update'), [
            'publisher_name' => 'PT Kiblat Buku Utama',
            'pic_name' => 'H. Asep Ridwan, M.Hum',
            'phone' => '081221458890',
            'address' => 'Jl. Lengkong Besar No. 127, Bandung',
            'ikapi_member_number' => '099/JBA/2021',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('ikapi_member_number');

    expect($profile->refresh()->ikapi_member_number)->toBe('041/JBA/2020');

    $this->actingAs($user)
        ->putJson(route('publisher.settings.update'), [
            'publisher_name' => 'PT Kiblat Buku Utama',
            'pic_name' => 'H. Asep Ridwan, M.Hum',
            'phone' => '081221458890',
            'address' => 'Jl. Lengkong Besar No. 127, Bandung',
            'ikapi_member_number' => '041/JBA/2020',
        ])
        ->assertOk()
        ->assertJsonPath('data.profile.member', '041/JBA/2020');
});

it('keeps the stored IKAPI member number when the field is not submitted', function () {
    [$user, $profile] = publisherSettingsFixture();

    $this->actingAs($user)
        ->putJson(route('publisher.settings.update'), [
            'publisher_name' => 'PT Kiblat Buku Utama',
            'pic_name' => 'H. Asep Ridwan, M.Hum',
            'phone' => '081221458890',
            'address' => 'Jl. Lengkong Besar No. 127, Bandung',
        ])
        ->assertOk()
        ->assertJsonPath('data.profile.member', '041/JBA/2020');

    expect($profile->refresh()->ikapi_member_number)->toBe('041/JBA/2020');
});

it('forbids buyers and guests from the publisher settings page', function () {
    [$user, $profile] = publisherSettingsFixture();
    $buyer = User::factory()->buyer()->create();

    $payload = [
        'publisher_name' => 'Dibajak',
        'pic_name' => 'Dibajak',
        'phone' => '081221458890',
        'address' => 'Jl. Bajakan No. 1, Bandung',
    ];

    $this->putJson(route('publisher.settings.update'), $payload)->assertUnauthorized();

    $this->actingAs($buyer)->get(route('publisher.settings'))->assertForbidden();
    $this->actingAs($buyer)
        ->putJson(route('publisher.settings.update'), $payload)
        ->assertForbidden();

    expect($profile->refresh()->publisher_name)->toBe('PT Kiblat Buku Utama');

    $this->actingAs($user)->get(route('publisher.settings'))->assertOk();
});
