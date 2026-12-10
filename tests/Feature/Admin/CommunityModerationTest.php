<?php

use App\Enums\ReportStatus;
use App\Models\AdminAuditLog;
use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('activates and deactivates a community with an audit trail', function () {
    $community = Community::factory()->create(['name' => 'Komunitas Uji']);

    $this->actingAs($this->admin)
        ->postJson(route('admin.communities.deactivate', ['community' => $community->id]))
        ->assertOk()
        ->assertJsonPath('data.community.status', Community::STATUS_INACTIVE);

    expect($community->refresh()->status)->toBe(Community::STATUS_INACTIVE);

    $this->actingAs($this->admin)
        ->postJson(route('admin.communities.deactivate', ['community' => $community->id]))
        ->assertStatus(409);

    $this->actingAs($this->admin)
        ->postJson(route('admin.communities.activate', ['community' => $community->id]))
        ->assertOk();

    expect($community->refresh()->status)->toBe(Community::STATUS_ACTIVE)
        ->and(AdminAuditLog::query()->where('action', 'community.deactivated')->count())->toBe(1)
        ->and(AdminAuditLog::query()->where('action', 'community.activated')->count())->toBe(1);
});

it('hides, restores and removes a topic', function () {
    $topic = CommunityTopic::factory()->create();

    $this->actingAs($this->admin)->postJson(route('admin.topics.hide', ['topic' => $topic->id]))->assertOk();
    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_HIDDEN);

    $this->actingAs($this->admin)->postJson(route('admin.topics.hide', ['topic' => $topic->id]))->assertStatus(409);

    $this->actingAs($this->admin)->postJson(route('admin.topics.restore', ['topic' => $topic->id]))->assertOk();
    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_PUBLISHED);

    $this->actingAs($this->admin)->postJson(route('admin.topics.remove', ['topic' => $topic->id]))->assertOk();
    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_REMOVED)
        ->and(AdminAuditLog::query()->where('target_type', 'community_topic')->count())->toBe(3);
});

it('hides, restores and removes a reply', function () {
    $reply = CommunityReply::factory()->create();

    $this->actingAs($this->admin)->postJson(route('admin.replies.hide', ['reply' => $reply->id]))->assertOk();
    expect($reply->refresh()->status)->toBe(CommunityReply::STATUS_HIDDEN);

    $this->actingAs($this->admin)->postJson(route('admin.replies.restore', ['reply' => $reply->id]))->assertOk();
    expect($reply->refresh()->status)->toBe(CommunityReply::STATUS_PUBLISHED);

    $this->actingAs($this->admin)->postJson(route('admin.replies.remove', ['reply' => $reply->id]))->assertOk();
    expect($reply->refresh()->status)->toBe(CommunityReply::STATUS_REMOVED)
        ->and(AdminAuditLog::query()->where('target_type', 'community_reply')->count())->toBe(3);
});

it('actions a reported topic and a reported reply', function () {
    $topic = CommunityTopic::factory()->create();
    $reply = CommunityReply::factory()->create();
    $reporter = User::factory()->buyer()->create();

    $topicReport = ContentReport::factory()->create([
        'reporter_user_id' => $reporter->id,
        'target_type' => 'topic',
        'target_id' => $topic->id,
        'reason' => 'spam',
        'status' => ReportStatus::Pending,
    ]);
    $replyReport = ContentReport::factory()->create([
        'reporter_user_id' => $reporter->id,
        'target_type' => 'reply',
        'target_id' => $reply->id,
        'reason' => 'abuse',
        'status' => ReportStatus::Pending,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $topicReport->id]), ['note' => 'Spam berulang.'])
        ->assertOk()
        ->assertJsonPath('data.target_status', CommunityTopic::STATUS_REMOVED);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $replyReport->id]))
        ->assertOk()
        ->assertJsonPath('data.target_status', CommunityReply::STATUS_REMOVED);

    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_REMOVED)
        ->and($reply->refresh()->status)->toBe(CommunityReply::STATUS_REMOVED)
        ->and($topicReport->refresh()->status)->toBe(ReportStatus::Actioned)
        ->and($replyReport->refresh()->status)->toBe(ReportStatus::Actioned);
});

it('forbids buyers and guests from community moderation', function () {
    $community = Community::factory()->create();
    $topic = CommunityTopic::factory()->create();

    $this->postJson(route('admin.communities.deactivate', ['community' => $community->id]))->assertUnauthorized();

    $this->actingAs(User::factory()->buyer()->create())
        ->postJson(route('admin.topics.remove', ['topic' => $topic->id]))
        ->assertForbidden();

    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_PUBLISHED);
});
