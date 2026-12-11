<?php

use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\User;
use Database\Seeders\CommunitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * PUBLIK-3: the public Community Literasi pages read MySQL and inject window.IKAPI_P7_DATA.
 *
 * The frontend module renders the payload, so these tests pin what the server hands over: the rows of the
 * URL, the published-only rule, the 404 guards and the counts the payload exposes.
 */
beforeEach(function () {
    $this->community = Community::factory()->create([
        'slug' => 'komunitas-uji',
        'name' => 'Komunitas Uji',
        'focus' => 'filologi',
        'focus_label' => 'Filologi & Aksara Kuno',
        'location' => 'Bandung, Jawa Barat',
        'summary' => 'Ringkasan komunitas uji.',
        'description' => 'Deskripsi komunitas uji.',
    ]);

    $this->topic = CommunityTopic::factory()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-001',
        'title' => 'Novel apa yang menarik untuk dibahas bersama?',
        'body' => 'Lagi cari novel dengan karakter dan konflik menarik untuk diskusi klub baca bulan ini.',
        'author_name' => 'Nadia',
        'created_at' => now()->subDays(3),
    ]);

    $this->reply = CommunityReply::factory()->create([
        'topic_id' => $this->topic->id,
        'reference' => 'RPL-UJI-001',
        'body' => 'Menurutku novel dengan banyak sudut pandang menarik untuk dibahas bersama.',
        'author_name' => 'Raka',
        'created_at' => now()->subDays(2),
    ]);

    $this->childReply = CommunityReply::factory()->create([
        'topic_id' => $this->topic->id,
        'parent_id' => $this->reply->id,
        'reference' => 'RPL-UJI-002',
        'body' => 'Setuju, dua narator biasanya paling ramai dibahas.',
        'author_name' => 'Dina',
        'created_at' => now()->subDay(),
    ]);
});

it('lists active communities from the database, newest activity first, with published counts', function () {
    Community::factory()->create(['slug' => 'komunitas-sepi', 'name' => 'Komunitas Sepi']);
    Community::factory()->inactive()->create(['slug' => 'komunitas-mati', 'name' => 'Komunitas Mati']);

    /* Moderation states never reach the public counts. */
    CommunityTopic::factory()->hidden()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-HIDDEN',
    ]);
    CommunityReply::factory()->removed()->create([
        'topic_id' => $this->topic->id,
        'reference' => 'RPL-UJI-REMOVED',
    ]);

    $response = $this->get(route('community'))
        ->assertOk()
        ->assertViewIs('buyer.community.index')
        ->assertSee('window.IKAPI_P7_DATA', false)
        ->assertSee('window.IKAPI_P7', false);

    $portal = $response->viewData('portal');

    expect($portal['page'])->toBe('directory')
        ->and(array_column($portal['communities'], 'id'))->toBe(['komunitas-uji', 'komunitas-sepi'])
        ->and($portal['communities'][0]['name'])->toBe('Komunitas Uji')
        ->and($portal['communities'][0]['focusLabel'])->toBe('Filologi & Aksara Kuno')
        ->and($portal['communities'][0]['shortDesc'])->toBe('Ringkasan komunitas uji.')
        ->and($portal['communities'][0]['topicCount'])->toBe(1)
        ->and($portal['communities'][0]['replyCount'])->toBe(2)
        ->and($portal['communities'][1]['topicCount'])->toBe(0)
        ->and($portal['communities'][1]['replyCount'])->toBe(0)
        ->and($portal['communities'][1]['lastActivityAt'])->toBeNull()
        ->and($portal['topics'])->toBe([])
        ->and($portal['replies'])->toBe([]);
});

it('renders the community profile with its newest topics and counts', function () {
    foreach (range(1, 6) as $hours) {
        CommunityTopic::factory()->create([
            'community_id' => $this->community->id,
            'reference' => 'TPC-UJI-10'.$hours,
            'created_at' => now()->subHours($hours),
        ]);
    }

    $response = $this->get(route('community.show', ['community' => 'komunitas-uji']))
        ->assertOk()
        ->assertViewIs('buyer.community.show')
        ->assertSee('Novel apa yang menarik untuk dibahas bersama?')
        ->assertSee('window.IKAPI_P7_DATA', false);

    $portal = $response->viewData('portal');

    expect($portal['page'])->toBe('profile')
        ->and($portal['communities'][0]['id'])->toBe('komunitas-uji')
        ->and($portal['communities'][0]['topicCount'])->toBe(7)
        ->and($portal['communities'][0]['replyCount'])->toBe(2)
        ->and($portal['topics'])->toHaveCount(5)
        ->and($portal['topics'][0]['reference'])->toBe('TPC-UJI-101')
        ->and($portal['topics'][0]['communityId'])->toBe('komunitas-uji');
});

it('lists the published topics of the discussion room with reply counts and last activity', function () {
    $newest = CommunityTopic::factory()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-003',
        'created_at' => now()->subHours(2),
    ]);
    CommunityReply::factory()->create([
        'topic_id' => $newest->id,
        'reference' => 'RPL-UJI-003',
        'created_at' => now()->subHour(),
    ]);
    CommunityTopic::factory()->hidden()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-HIDDEN',
    ]);

    $portal = $this->get(route('community.discussion', ['community' => 'komunitas-uji']))
        ->assertOk()
        ->assertViewIs('buyer.community.discussion')
        ->assertSee('window.IKAPI_P7_DATA', false)
        ->viewData('portal');

    expect($portal['page'])->toBe('room')
        ->and(array_column($portal['topics'], 'reference'))->toBe(['TPC-UJI-003', 'TPC-UJI-001'])
        ->and($portal['topics'][0]['replyCount'])->toBe(1)
        ->and($portal['topics'][0]['lastActivityAt'])->toBeGreaterThan($portal['topics'][0]['createdAt'])
        ->and($portal['topics'][1]['replyCount'])->toBe(2)
        ->and($portal['topics'][1]['lastActivityAt'])->toBeGreaterThan($portal['topics'][1]['createdAt'])
        ->and($portal['topics'][1]['dateText'])->toEndWith('WIB')
        ->and($portal['communities'][0]['topicCount'])->toBe(2);
});

it('renders one topic with its published replies and drops hidden or removed rows', function () {
    $hidden = CommunityReply::factory()->hidden()->create([
        'topic_id' => $this->topic->id,
        'reference' => 'RPL-UJI-HIDDEN',
        'created_at' => now()->subHours(3),
    ]);
    CommunityReply::factory()->removed()->create([
        'topic_id' => $this->topic->id,
        'reference' => 'RPL-UJI-DELETED',
        'created_at' => now()->subHours(2),
    ]);

    /* A published child of a hidden comment stays visible but loses the "Membalas" context. */
    CommunityReply::factory()->create([
        'topic_id' => $this->topic->id,
        'parent_id' => $hidden->id,
        'reference' => 'RPL-UJI-ORPHAN',
        'created_at' => now()->subHour(),
    ]);

    $response = $this->get(route('community.topic', ['community' => 'komunitas-uji', 'topic' => 'TPC-UJI-001']))
        ->assertOk()
        ->assertViewIs('buyer.community.topic')
        ->assertSee('window.IKAPI_P7_DATA', false);

    $portal = $response->viewData('portal');

    expect($portal['page'])->toBe('topic')
        ->and(array_column($portal['topics'], 'reference'))->toBe(['TPC-UJI-001'])
        ->and($portal['topics'][0]['replyCount'])->toBe(3)
        ->and($portal['topics'][0]['title'])->toBe('Novel apa yang menarik untuk dibahas bersama?')
        ->and(array_column($portal['replies'], 'reference'))->toBe(['RPL-UJI-001', 'RPL-UJI-002', 'RPL-UJI-ORPHAN'])
        ->and($portal['replies'][0]['authorName'])->toBe('Raka')
        ->and($portal['replies'][0]['parentReference'])->toBeNull()
        ->and($portal['replies'][1]['parentReference'])->toBe('RPL-UJI-001')
        ->and($portal['replies'][2]['parentReference'])->toBeNull()
        ->and($portal['replies'][1]['topicId'])->toBe('TPC-UJI-001')
        ->and($portal['replies'][1]['communityId'])->toBe('komunitas-uji')
        ->and($portal['replies'][0]['dateText'])->toEndWith('WIB');
});

it('resolves the parent comment for the reply page and refuses a reply of another topic', function () {
    $portal = $this->get(route('community.reply', [
        'community' => 'komunitas-uji',
        'topic' => 'TPC-UJI-001',
        'reply' => 'RPL-UJI-001',
    ]))
        ->assertOk()
        ->assertViewIs('buyer.community.reply')
        ->assertSee('window.IKAPI_P7_DATA', false)
        ->viewData('portal');

    expect($portal['page'])->toBe('reply')
        ->and($portal['replies'][0]['reference'])->toBe('RPL-UJI-001')
        ->and($portal['topics'][0]['reference'])->toBe('TPC-UJI-001');

    $otherTopic = CommunityTopic::factory()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-002',
    ]);
    CommunityReply::factory()->create([
        'topic_id' => $otherTopic->id,
        'reference' => 'RPL-UJI-OTHER',
    ]);

    $this->get(route('community.reply', [
        'community' => 'komunitas-uji',
        'topic' => 'TPC-UJI-001',
        'reply' => 'RPL-UJI-OTHER',
    ]))->assertNotFound();

    $this->get(route('community.reply', [
        'community' => 'komunitas-uji',
        'topic' => 'TPC-UJI-001',
        'reply' => 'RPL-UJI-UNKNOWN',
    ]))->assertNotFound();

    /* Without a parent the page still renders the "target comment is gone" state. */
    $this->get(route('community.reply', ['community' => 'komunitas-uji', 'topic' => 'TPC-UJI-001']))
        ->assertOk();
});

it('404s an unknown or inactive community on every read page', function () {
    $inactive = Community::factory()->inactive()->create(['slug' => 'komunitas-mati']);
    CommunityTopic::factory()->create([
        'community_id' => $inactive->id,
        'reference' => 'TPC-MATI-001',
    ]);

    $this->get(route('community.show', ['community' => 'tidak-ada']))->assertNotFound();
    $this->get(route('community.discussion', ['community' => 'tidak-ada']))->assertNotFound();
    $this->get(route('community.topic', ['community' => 'tidak-ada', 'topic' => 'TPC-UJI-001']))->assertNotFound();
    $this->get(route('community.reply', ['community' => 'tidak-ada', 'topic' => 'TPC-UJI-001']))->assertNotFound();

    $this->get(route('community.show', ['community' => 'komunitas-mati']))->assertNotFound();
    $this->get(route('community.discussion', ['community' => 'komunitas-mati']))->assertNotFound();
    $this->get(route('community.topic', ['community' => 'komunitas-mati', 'topic' => 'TPC-MATI-001']))->assertNotFound();
    $this->get(route('community.reply', ['community' => 'komunitas-mati', 'topic' => 'TPC-MATI-001']))->assertNotFound();
});

it('404s a topic of another community and a topic that is not published', function () {
    $other = Community::factory()->create(['slug' => 'komunitas-lain']);
    CommunityTopic::factory()->create([
        'community_id' => $other->id,
        'reference' => 'TPC-LAIN-001',
    ]);
    CommunityTopic::factory()->hidden()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-UJI-HIDDEN',
    ]);

    $this->get(route('community.topic', ['community' => 'komunitas-uji', 'topic' => 'TPC-LAIN-001']))->assertNotFound();
    $this->get(route('community.topic', ['community' => 'komunitas-uji', 'topic' => 'TPC-UJI-HILANG']))->assertNotFound();
    $this->get(route('community.topic', ['community' => 'komunitas-uji', 'topic' => 'TPC-UJI-HIDDEN']))->assertNotFound();
    $this->get(route('community.discussion', ['community' => 'komunitas-lain']))
        ->assertOk()
        ->assertViewHas('portal', fn (array $portal): bool => array_column($portal['topics'], 'reference') === ['TPC-LAIN-001']);
});

it('resolves the seeded dataset through the real database rows', function () {
    $this->seed(CommunitySeeder::class);

    $directory = $this->get(route('community'))
        ->assertOk()
        ->assertSee('community-filologi', false)
        ->viewData('portal');

    $filologi = collect($directory['communities'])->firstWhere('id', 'community-filologi');

    expect($filologi['name'])->toBe('Komunitas Filologi Pasundan')
        ->and($filologi['photo'])->toBe('/assets/ikapi/events/event-community.jpg')
        ->and($filologi['focusPoints'])->not->toBeEmpty()
        ->and($filologi['topicCount'])->toBe(2)
        ->and($filologi['replyCount'])->toBe(1);

    $room = $this->get(route('community.discussion', ['community' => 'community-filologi']))
        ->assertOk()
        ->assertViewIs('buyer.community.discussion')
        ->viewData('portal');

    expect($room['communities'][0]['id'])->toBe('community-filologi')
        ->and(array_column($room['topics'], 'reference'))->toBe(['TPC-2026-104', 'TPC-2026-103'])
        ->and(array_column($room['topics'], 'id'))->toBe(['TPC-2026-104', 'TPC-2026-103']);

    $topic = $this->get(route('community.topic', ['community' => 'community-klub-buku', 'topic' => 'TPC-2026-101']))
        ->assertOk()
        ->viewData('portal');

    expect($topic['topics'][0]['reference'])->toBe('TPC-2026-101')
        ->and($topic['topics'][0]['replyCount'])->toBe(4)
        ->and(array_column($topic['replies'], 'reference'))
        ->toBe(['RPL-2026-201', 'RPL-2026-202', 'RPL-2026-207', 'RPL-2026-208']);

    $reply = $this->get(route('community.reply', [
        'community' => 'community-klub-buku',
        'topic' => 'TPC-2026-101',
        'reply' => 'RPL-2026-208',
    ]))
        ->assertOk()
        ->assertViewIs('buyer.community.reply')
        ->viewData('portal');

    expect($reply['page'])->toBe('reply')
        ->and(array_column($reply['replies'], 'reference'))->toContain('RPL-2026-208');
});

it('carries the write endpoints and the account state in the payload', function () {
    $guest = $this->get(route('community.discussion', ['community' => 'komunitas-uji']))
        ->assertOk()
        ->viewData('portal');

    expect($guest['authenticated'])->toBeFalse()
        ->and($guest['user'])->toBeNull()
        ->and($guest['loginUrl'])->toBe(route('login'))
        ->and($guest['endpoints']['topicStore'])->toBe(route('community.topics.store', ['community' => '__community__']))
        ->and($guest['endpoints']['replyStore'])->toBe(route('community.replies.store', ['community' => '__community__', 'topic' => '__topic__']))
        ->and($guest['endpoints']['topicReport'])->toBe(route('community.topics.report', ['community' => '__community__', 'topic' => '__topic__']))
        ->and($guest['endpoints']['replyReport'])->toBe(route('community.replies.report', ['community' => '__community__', 'topic' => '__topic__', 'reply' => '__reply__']));

    $buyer = User::factory()->buyer()->create(['name' => 'Pembeli Uji']);

    $authenticated = $this->actingAs($buyer)
        ->get(route('community.topic', ['community' => 'komunitas-uji', 'topic' => 'TPC-UJI-001']))
        ->assertOk()
        ->viewData('portal');

    expect($authenticated['authenticated'])->toBeTrue()
        ->and($authenticated['user']['id'])->toBe($buyer->id)
        ->and($authenticated['user']['name'])->toBe('Pembeli Uji');
});
