<?php

use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('lists communities with published topic and reply counts, excluding hidden and removed content', function () {
    $community = Community::factory()->create([
        'name' => 'Komunitas Uji Publikasi',
        'slug' => 'komunitas-uji-publikasi',
    ]);

    $publishedOne = CommunityTopic::factory()->create([
        'community_id' => $community->id,
        'created_at' => '2026-02-01 08:00:00',
        'updated_at' => '2026-02-01 08:00:00',
    ]);
    $publishedTwo = CommunityTopic::factory()->create([
        'community_id' => $community->id,
        'created_at' => '2026-02-02 08:00:00',
        'updated_at' => '2026-02-02 08:00:00',
    ]);
    $hiddenTopic = CommunityTopic::factory()->hidden()->create(['community_id' => $community->id]);
    CommunityTopic::factory()->removed()->create(['community_id' => $community->id]);

    CommunityReply::factory()->count(2)->create(['topic_id' => $publishedOne->id]);
    CommunityReply::factory()->hidden()->create(['topic_id' => $publishedOne->id]);
    CommunityReply::factory()->removed()->create(['topic_id' => $publishedTwo->id]);
    /* A published reply whose topic is hidden must not be counted. */
    CommunityReply::factory()->create(['topic_id' => $hiddenTopic->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.communities'))
        ->assertOk()
        ->assertViewIs('admin.communities')
        ->assertViewHas('communities', function (array $rows) use ($community): bool {
            return count($rows) === 1
                && $rows[0]['id'] === $community->id
                && $rows[0]['name'] === 'Komunitas Uji Publikasi'
                && $rows[0]['topicCount'] === 2
                && $rows[0]['replyCount'] === 2
                && $rows[0]['photoAlt'] === 'Foto ilustrasi kegiatan komunitas';
        });
});

it('orders communities by newest published activity and reports the last activity date', function () {
    $older = Community::factory()->create([
        'name' => 'Komunitas Lama',
        'created_at' => '2025-12-01 00:00:00',
        'updated_at' => '2025-12-01 00:00:00',
    ]);
    $newer = Community::factory()->create([
        'name' => 'Komunitas Baru',
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);
    $quiet = Community::factory()->create([
        'name' => 'Komunitas Sunyi',
        'created_at' => '2026-06-01 00:00:00',
        'updated_at' => '2026-06-01 00:00:00',
    ]);

    CommunityTopic::factory()->create([
        'community_id' => $older->id,
        'created_at' => '2026-01-10 03:30:00',
        'updated_at' => '2026-01-10 03:30:00',
    ]);
    $recentTopic = CommunityTopic::factory()->create([
        'community_id' => $newer->id,
        'created_at' => '2026-03-05 02:00:00',
        'updated_at' => '2026-03-05 02:00:00',
    ]);
    CommunityReply::factory()->create([
        'topic_id' => $recentTopic->id,
        'created_at' => '2026-04-07 09:00:00',
        'updated_at' => '2026-04-07 09:00:00',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.communities'))
        ->assertOk()
        ->assertViewHas('communities', function (array $rows) use ($older, $newer, $quiet): bool {
            $names = array_column($rows, 'name');
            $byId = collect($rows)->keyBy('id');

            return $names === ['Komunitas Baru', 'Komunitas Lama', 'Komunitas Sunyi']
                && $byId[$newer->id]['lastActivity'] === '07 Apr 2026'
                && $byId[$older->id]['lastActivity'] === '10 Jan 2026'
                && $byId[$quiet->id]['lastActivity'] === '-';
        });
});

it('renders an empty directory when no community exists', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.communities'))
        ->assertOk()
        ->assertViewHas('communities', fn (array $rows): bool => $rows === []);
});

it('activates and deactivates a community and reflects it in the directory payload', function () {
    $community = Community::factory()->inactive()->create([
        'name' => 'Komunitas Nonaktif',
        'slug' => 'komunitas-nonaktif',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.communities.activate', ['community' => $community->id]))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.community.status', Community::STATUS_ACTIVE);

    $this->actingAs($this->admin)
        ->get(route('admin.communities'))
        ->assertOk()
        ->assertViewHas('communities', fn (array $rows): bool => $rows[0]['id'] === $community->id
            && $rows[0]['status'] === Community::STATUS_ACTIVE);

    $this->actingAs($this->admin)
        ->postJson(route('admin.communities.deactivate', ['community' => $community->id]))
        ->assertOk()
        ->assertJsonPath('data.community.status', Community::STATUS_INACTIVE);

    $this->actingAs($this->admin)
        ->get(route('admin.communities'))
        ->assertOk()
        ->assertViewHas('communities', fn (array $rows): bool => $rows[0]['status'] === Community::STATUS_INACTIVE);
});

it('denies non-administrators from the directory page and its endpoints', function () {
    $community = Community::factory()->create();
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.communities'))->assertForbidden();
    $this->actingAs($buyer)
        ->postJson(route('admin.communities.activate', ['community' => $community->id]))
        ->assertForbidden();
});
