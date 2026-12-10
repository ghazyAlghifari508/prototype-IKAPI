<?php

use App\Enums\PublisherStatus;
use App\Models\AdminAuditLog;
use App\Models\IkapiMember;
use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->publisherUser = User::factory()->publisher()->create(['email' => 'penerbit.uji@example.test']);
    $this->profile = PublisherProfile::factory()->create([
        'user_id' => $this->publisherUser->id,
        'publisher_name' => 'PT Uji Penerbit',
        'slug' => 'pt-uji-penerbit',
        'status' => PublisherStatus::Pending,
        'approved_at' => null,
    ]);
});

it('lists real publisher applications on the admin users page', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.users'))
        ->assertOk()
        ->assertViewIs('admin.users')
        ->assertSee('PT Uji Penerbit')
        ->assertViewHas('publisherApplications', function (array $rows): bool {
            return count($rows) === 1
                && $rows[0]['name'] === 'PT Uji Penerbit'
                && $rows[0]['registration'] === 'pending'
                && $rows[0]['id'] === $this->profile->id;
        });
});

it('approves a pending publisher and records the decision', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.users.approve', ['profile' => $this->profile->id]))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.status', 'approved');

    $profile = $this->profile->refresh();

    expect($profile->status)->toBe(PublisherStatus::Approved)
        ->and($profile->approved_at)->not->toBeNull()
        ->and(PublisherVerification::query()->where('publisher_profile_id', $profile->id)->where('decision', 'approved')->exists())->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'publisher.approved')->where('target_id', $profile->id)->exists())->toBeTrue();
});

it('rejects a pending publisher with a reason', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.users.reject', ['profile' => $this->profile->id]), [
            'reason' => 'Berkas legalitas belum lengkap.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    $verification = PublisherVerification::query()->firstOrFail();

    expect($this->profile->refresh()->status)->toBe(PublisherStatus::Rejected)
        ->and($verification->decision)->toBe('rejected')
        ->and($verification->reason)->toBe('Berkas legalitas belum lengkap.')
        ->and($verification->reviewed_by_user_id)->toBe($this->admin->id);
});

it('requires a rejection reason and refuses revisited applications', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.users.reject', ['profile' => $this->profile->id]), ['reason' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    $this->profile->forceFill(['status' => PublisherStatus::Approved])->save();

    $this->actingAs($this->admin)
        ->postJson(route('admin.users.approve', ['profile' => $this->profile->id]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_state');
});

it('denies non-administrators', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.users'))->assertForbidden();
    $this->actingAs($buyer)
        ->postJson(route('admin.users.approve', ['profile' => $this->profile->id]))
        ->assertForbidden();
});

it('shows a freshly registered publisher application and lets the admin approve it', function () {
    $member = IkapiMember::factory()->create(['member_number' => '777/JBA/2026']);

    $this->post('/daftar/penerbit', [
        'publisher_name' => 'CV Pendaftar Baru',
        'ikapi_member_number' => $member->member_number,
        'address' => 'Jl. Pendaftaran No. 10, Bandung, Jawa Barat 40111',
        'pic_name' => 'Nama Penanggung',
        'email' => 'pendaftar.baru@example.test',
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'terms' => '1',
    ])->assertRedirect(route('publisher.status'));

    $profile = PublisherProfile::query()->where('publisher_name', 'CV Pendaftar Baru')->firstOrFail();

    expect($profile->status)->toBe(PublisherStatus::Pending);

    $this->actingAs($this->admin)
        ->get(route('admin.users'))
        ->assertOk()
        ->assertSee('CV Pendaftar Baru');

    $this->actingAs($this->admin)
        ->postJson(route('admin.users.approve', ['profile' => $profile->id]))
        ->assertOk();

    expect($profile->refresh()->status)->toBe(PublisherStatus::Approved);
});

it('deactivates a non-admin account', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($this->admin)
        ->postJson(route('admin.users.deactivate', ['user' => $buyer->id]))
        ->assertOk();

    expect($buyer->refresh()->status->value)->toBe('inactive');
});
