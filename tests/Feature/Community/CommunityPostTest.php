<?php

use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->buyer = User::factory()->buyer()->create();
    $this->community = Community::factory()->create(['slug' => 'komunitas-uji']);
    $this->topic = CommunityTopic::factory()->create([
        'community_id' => $this->community->id,
        'reference' => 'TPC-2026-101',
        'status' => CommunityTopic::STATUS_PUBLISHED,
    ]);
});

it('creates a topic from an authenticated active account', function () {
    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.store', ['community' => $this->community->slug]), [
            'title' => 'Buku apa yang cocok untuk klub baca pemula?',
            'body' => 'Saya ingin memulai klub baca di lingkungan kantor dan mencari judul yang ramah pemula.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.topic.title', 'Buku apa yang cocok untuk klub baca pemula?');

    $topic = CommunityTopic::query()->where('title', 'like', 'Buku apa%')->firstOrFail();

    expect($topic->community_id)->toBe($this->community->id)
        ->and($topic->user_id)->toBe($this->buyer->id)
        ->and($topic->author_name)->toBe($this->buyer->name)
        ->and($topic->status)->toBe(CommunityTopic::STATUS_PUBLISHED)
        ->and($topic->reference)->toStartWith('TPC-');
});

it('validates the topic payload and refuses inactive communities', function () {
    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.store', ['community' => $this->community->slug]), ['title' => 'no', 'body' => 'short'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'body']);

    $inactive = Community::factory()->inactive()->create(['slug' => 'komunitas-mati']);

    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.store', ['community' => $inactive->slug]), [
            'title' => 'Diskusi di komunitas nonaktif',
            'body' => 'Topik ini seharusnya tidak pernah tersimpan.',
        ])
        ->assertNotFound();
});

it('requires an authenticated account to write or report', function () {
    $this->postJson(route('community.topics.store', ['community' => $this->community->slug]), [
        'title' => 'Topik tanpa login',
        'body' => 'Harus ditolak karena belum masuk.',
    ])->assertUnauthorized();

    $this->postJson(route('community.replies.store', [
        'community' => $this->community->slug,
        'topic' => $this->topic->reference,
    ]), ['body' => 'Balasan tanpa login harus ditolak.'])->assertUnauthorized();

    $this->postJson(route('community.topics.report', [
        'community' => $this->community->slug,
        'topic' => $this->topic->reference,
    ]), ['reason' => 'spam'])->assertUnauthorized();

    expect(CommunityTopic::query()->count())->toBe(1)
        ->and(ContentReport::query()->count())->toBe(0);
});

it('replies to a topic and to a reply', function () {
    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.store', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['body' => 'Menurut saya mulai dari kumpulan cerpen supaya ringan.'])
        ->assertCreated();

    $parent = CommunityReply::query()->firstOrFail();

    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.store', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['body' => 'Setuju, tambahkan satu novel pendek.', 'parent' => $parent->reference])
        ->assertCreated();

    $child = CommunityReply::query()->whereNotNull('parent_id')->firstOrFail();

    expect($child->parent_id)->toBe($parent->id)
        ->and($parent->reference)->toStartWith('RPL-')
        ->and($parent->topic_id)->toBe($this->topic->id);

    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.store', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['body' => 'Balasan dengan induk yang salah.', 'parent' => 'RPL-TIDAK-ADA'])
        ->assertUnprocessable();
});

it('refuses a topic that belongs to another community', function () {
    $otherCommunity = Community::factory()->create(['slug' => 'komunitas-lain']);
    $foreignTopic = CommunityTopic::factory()->create(['community_id' => $otherCommunity->id]);

    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.store', [
            'community' => $this->community->slug,
            'topic' => $foreignTopic->reference,
        ]), ['body' => 'Balasan lintas komunitas harus ditolak.'])
        ->assertNotFound();
});

it('records a report once per account and target', function () {
    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.report', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['reason' => 'spam', 'details' => 'Promosi berulang di banyak topik.'])
        ->assertOk();

    $first = ContentReport::query()->firstOrFail();

    expect($first->target_type)->toBe('topic')
        ->and($first->target_id)->toBe($this->topic->id)
        ->and($first->status->value)->toBe('pending')
        ->and($first->reporter_user_id)->toBe($this->buyer->id);

    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.report', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['reason' => 'spam'])
        ->assertOk();

    expect(ContentReport::query()->count())->toBe(1);

    $this->actingAs($this->buyer)
        ->postJson(route('community.topics.report', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
        ]), ['reason' => 'tidak-ada-alasan'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
});

it('reports a reply inside its own topic', function () {
    $reply = CommunityReply::factory()->create([
        'topic_id' => $this->topic->id,
        'reference' => 'RPL-2026-201',
    ]);

    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.report', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
            'reply' => $reply->reference,
        ]), ['reason' => 'abuse'])
        ->assertOk();

    expect(ContentReport::query()->where('target_type', 'reply')->where('target_id', $reply->id)->count())->toBe(1);

    $otherReply = CommunityReply::factory()->create(['topic_id' => CommunityTopic::factory()->create(['community_id' => $this->community->id])->id]);

    $this->actingAs($this->buyer)
        ->postJson(route('community.replies.report', [
            'community' => $this->community->slug,
            'topic' => $this->topic->reference,
            'reply' => $otherReply->reference,
        ]), ['reason' => 'abuse'])
        ->assertNotFound();
});
