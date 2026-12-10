<?php

use App\Enums\ReportStatus;
use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->portal = function (): array {
        return $this->actingAs($this->admin)
            ->get(route('admin.discussion-moderation'))
            ->assertOk()
            ->viewData('portal');
    };
});

/**
 * One report on a community topic or reply, as the buyer reporting flow creates it.
 */
function discussionReport(
    string $targetType,
    int $targetId,
    string $reason = 'spam',
    ?string $details = null,
    ReportStatus $status = ReportStatus::Pending,
    int $minutesAgo = 0,
): ContentReport {
    $report = ContentReport::factory()->create([
        'reporter_user_id' => User::factory()->buyer()->create()->id,
        'target_type' => $targetType,
        'target_id' => $targetId,
        'reason' => $reason,
        'details' => $details,
        'status' => $status,
    ]);

    if ($minutesAgo > 0) {
        $report->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
    }

    return $report;
}

it('queues topic and reply reports, newest first, and ignores other report targets', function () {
    $community = Community::factory()->create(['name' => 'Komunitas Uji', 'slug' => 'komunitas-uji']);
    $topic = CommunityTopic::factory()->create([
        'community_id' => $community->id,
        'title' => 'Novel apa yang menarik untuk dibahas bersama?',
        'body' => 'Lagi cari novel dengan karakter dan konflik menarik untuk diskusi klub baca bulan ini.',
        'author_name' => 'Nadia',
    ]);
    $reply = CommunityReply::factory()->create([
        'topic_id' => $topic->id,
        'body' => 'Menurutku novel dengan banyak sudut pandang menarik untuk dibahas bersama.',
        'author_name' => '',
        'user_id' => User::factory()->create(['name' => 'Dina'])->id,
    ]);

    $topicReport = discussionReport('topic', $topic->id, 'spam', 'Promo berulang.', ReportStatus::Pending, 30);
    $replyReport = discussionReport('reply', $reply->id, 'abuse', null, ReportStatus::Pending, 10);
    $kept = discussionReport('topic', $topic->id, 'hate', null, ReportStatus::Dismissed, 20);
    $removed = discussionReport('reply', $reply->id, 'privacy', 'Data pribadi.', ReportStatus::Actioned, 40);

    /* Reports on books and reviews belong to the catalog/review queues, never to this one. */
    ContentReport::factory()->create(['target_type' => 'book']);
    ContentReport::factory()->create(['target_type' => 'review']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.discussion-moderation'))
        ->assertOk()
        ->assertViewIs('admin.discussion-moderation')
        ->assertSee('window.IKAPI_P9_DATA', false);

    $portal = $response->viewData('portal');

    expect($portal['serverBacked'])->toBeTrue()
        ->and(array_column($portal['records'], 'reportId'))
        ->toBe([$replyReport->id, $kept->id, $topicReport->id, $removed->id]);

    $entry = $portal['records'][0];

    expect($entry['targetType'])->toBe('reply')
        ->and($entry['targetId'])->toBe($reply->id)
        ->and($entry['community'])->toBe('komunitas-uji')
        ->and($entry['communityName'])->toBe('Komunitas Uji')
        ->and($entry['topicTitle'])->toBe('Novel apa yang menarik untuk dibahas bersama?')
        ->and($entry['author'])->toBe('Dina')
        ->and($entry['excerpt'])->toBe('Menurutku novel dengan banyak sudut pandang menarik untuk dibahas bersama.')
        ->and($entry['category'])->toBe('Kata Kasar')
        ->and($entry['reporters'])->toBe(2)
        ->and($entry['reportedAt'])->toStartWith('20')
        ->and($entry['timeText'])->toEndWith('WIB')
        ->and($entry['decision'])->toBe('pending')
        ->and($entry['note'])->toBe('')
        ->and($entry['statusLabel'])->toBe('Menunggu');

    $byId = collect($portal['records'])->keyBy('reportId');

    expect($byId[$topicReport->id]['targetType'])->toBe('topic')
        ->and($byId[$topicReport->id]['author'])->toBe('Nadia')
        ->and($byId[$topicReport->id]['category'])->toBe('Spam & Promosi')
        ->and($byId[$topicReport->id]['excerpt'])
        ->toBe('Lagi cari novel dengan karakter dan konflik menarik untuk diskusi klub baca bulan ini.')
        ->and($byId[$topicReport->id]['note'])->toBe('Promo berulang.')
        ->and($byId[$kept->id]['decision'])->toBe('kept')
        ->and($byId[$kept->id]['statusLabel'])->toBe('Ditolak laporannya')
        ->and($byId[$removed->id]['decision'])->toBe('removed')
        ->and($byId[$removed->id]['statusLabel'])->toBe('Konten dihapus')
        ->and($portal['counts'])->toBe(['pending' => 2, 'kept' => 1, 'removed' => 1, 'all' => 4]);
});

it('maps every report reason to its queue category', function () {
    $topic = CommunityTopic::factory()->create();

    $labels = [
        'spam' => 'Spam & Promosi',
        'abuse' => 'Kata Kasar',
        'hate' => 'Ujaran Kebencian',
        'privacy' => 'Data Pribadi',
        'other' => 'Lainnya',
        'metadata' => 'metadata',
    ];

    foreach (array_keys($labels) as $index => $reason) {
        discussionReport('topic', $topic->id, $reason, null, ReportStatus::Pending, 60 - $index);
    }

    $portal = ($this->portal)();

    expect(collect($portal['records'])->pluck('category')->sort()->values()->all())
        ->toBe(collect(array_values($labels))->sort()->values()->all());
});

it('falls back to the topic title when the reported body is empty', function () {
    $topic = CommunityTopic::factory()->create(['title' => 'Topik tanpa isi', 'body' => '']);
    discussionReport('topic', $topic->id, 'spam');

    expect(($this->portal)()['records'][0]['excerpt'])->toBe('Topik tanpa isi');
});

it('truncates the reported excerpt to roughly 280 characters', function () {
    $topic = CommunityTopic::factory()->create(['body' => str_repeat('a', 400)]);
    discussionReport('topic', $topic->id, 'spam');

    $excerpt = ($this->portal)()['records'][0]['excerpt'];

    expect(strlen($excerpt))->toBeLessThanOrEqual(300)
        ->and($excerpt)->toEndWith('...');
});

it('dismisses a report through the real endpoint and keeps the content', function () {
    $topic = CommunityTopic::factory()->create();
    $report = discussionReport('topic', $topic->id, 'spam', 'Promo berulang.', ReportStatus::Pending, 5);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.dismiss', ['report' => $report->id]))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.report.status', 'dismissed');

    /* A handled report cannot be sent again. */
    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.dismiss', ['report' => $report->id]))
        ->assertStatus(409);

    expect($report->refresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($topic->refresh()->status)->toBe(CommunityTopic::STATUS_PUBLISHED);

    $portal = ($this->portal)();

    expect($portal['records'])->toHaveCount(1)
        ->and($portal['records'][0]['decision'])->toBe('kept')
        ->and($portal['records'][0]['statusLabel'])->toBe('Ditolak laporannya')
        ->and($portal['counts'])->toBe(['pending' => 0, 'kept' => 1, 'removed' => 0, 'all' => 1]);
});

it('removes reported content and closes the report through the real endpoint', function () {
    $topic = CommunityTopic::factory()->create(['title' => 'Topik dilaporkan']);
    $topicReport = discussionReport('topic', $topic->id, 'spam', 'Spam berulang.', ReportStatus::Pending, 20);
    $reply = CommunityReply::factory()->create(['topic_id' => $topic->id]);
    $replyReport = discussionReport('reply', $reply->id, 'abuse', null, ReportStatus::Pending, 10);

    /* A handling note longer than the endpoint accepts is rejected and nothing moves. */
    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $replyReport->id]), ['note' => str_repeat('x', 501)])
        ->assertStatus(422);

    expect($reply->refresh()->status)->toBe(CommunityReply::STATUS_PUBLISHED);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $topicReport->id]), ['note' => 'Spam berulang.'])
        ->assertOk()
        ->assertJsonPath('data.report.status', 'actioned')
        ->assertJsonPath('data.target_status', CommunityTopic::STATUS_REMOVED);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $replyReport->id]))
        ->assertOk()
        ->assertJsonPath('data.target_status', CommunityReply::STATUS_REMOVED);

    expect($topic->refresh()->status)->toBe(CommunityTopic::STATUS_REMOVED)
        ->and($reply->refresh()->status)->toBe(CommunityReply::STATUS_REMOVED)
        ->and($topicReport->refresh()->status)->toBe(ReportStatus::Actioned)
        ->and($replyReport->refresh()->status)->toBe(ReportStatus::Actioned);

    $portal = ($this->portal)();
    $records = collect($portal['records'])->keyBy('reportId');

    expect($records[$topicReport->id]['decision'])->toBe('removed')
        ->and($records[$topicReport->id]['statusLabel'])->toBe('Konten dihapus')
        ->and($records[$replyReport->id]['decision'])->toBe('removed')
        ->and($portal['counts'])->toBe(['pending' => 0, 'kept' => 0, 'removed' => 2, 'all' => 2]);
});

it('skips a report whose content no longer exists', function () {
    $topic = CommunityTopic::factory()->create();
    discussionReport('topic', $topic->id, 'spam', null, ReportStatus::Pending, 20);
    discussionReport('topic', 987654321, 'spam', 'Konten hantu.', ReportStatus::Pending, 10);

    $portal = ($this->portal)();

    expect($portal['records'])->toHaveCount(1)
        ->and($portal['records'][0]['targetId'])->toBe($topic->id);
});

it('exposes the mutation endpoints the queue buttons call', function () {
    $topic = CommunityTopic::factory()->create();
    $reply = CommunityReply::factory()->create(['topic_id' => $topic->id]);
    $report = discussionReport('topic', $topic->id, 'spam');

    $endpoints = ($this->portal)()['endpoints'];

    expect(array_keys($endpoints))->toBe([
        'dismiss', 'action', 'hideTopic', 'restoreTopic', 'removeTopic',
        'hideReply', 'restoreReply', 'removeReply',
    ]);

    foreach ($endpoints as $template) {
        expect($template)->toContain('__ID__');
    }

    expect(str_replace('__ID__', (string) $report->id, $endpoints['dismiss']))
        ->toBe(route('admin.reports.dismiss', ['report' => $report->id]))
        ->and(str_replace('__ID__', (string) $report->id, $endpoints['action']))
        ->toBe(route('admin.reports.action', ['report' => $report->id]))
        ->and(str_replace('__ID__', (string) $topic->id, $endpoints['removeTopic']))
        ->toBe(route('admin.topics.remove', ['topic' => $topic->id]))
        ->and(str_replace('__ID__', (string) $reply->id, $endpoints['removeReply']))
        ->toBe(route('admin.replies.remove', ['reply' => $reply->id]));
});

it('renders the empty queue without demo rows for a fresh administrator', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.discussion-moderation'))
        ->assertOk()
        ->assertSee('window.IKAPI_P9_DATA', false)
        ->assertDontSee('DRPT-DEMO-01')
        ->assertDontSee('TPC-2026-101');

    $portal = $response->viewData('portal');

    expect($portal['serverBacked'])->toBeTrue()
        ->and($portal['records'])->toBe([])
        ->and($portal['counts'])->toBe(['pending' => 0, 'kept' => 0, 'removed' => 0, 'all' => 0]);
});

it('denies non-administrators', function () {
    $this->actingAs(User::factory()->buyer()->create())
        ->get(route('admin.discussion-moderation'))
        ->assertForbidden();

    $this->actingAs(User::factory()->publisher()->create())
        ->get(route('admin.discussion-moderation'))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('admin.discussion-moderation'))->assertRedirect(route('login'));
});
