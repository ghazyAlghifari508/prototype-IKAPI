<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Administrator "Moderasi Diskusi Komunitas" queue (ADM-6). Every row is one `content_reports` row
 * that targets a community topic or reply, joined to the real topic/reply, its author and its
 * community, so the queue can only show reports that exist in the database. The queue reports the
 * moderation decision (Pertahankan/Hapus Konten) through the shared report endpoints; the content
 * endpoints are exposed for direct actions.
 */
class DiscussionModerationPageController extends Controller
{
    /**
     * Buyer report reason (community discussion reporting flow) mapped to the queue category.
     */
    private const CATEGORY_LABELS = [
        'spam' => 'Spam & Promosi',
        'abuse' => 'Kata Kasar',
        'hate' => 'Ujaran Kebencian',
        'privacy' => 'Data Pribadi',
        'other' => 'Lainnya',
    ];

    /**
     * The module's decision labels (resources/js/ikapi/p9/discussion-moderation.js).
     */
    private const STATUS_LABELS = [
        'pending' => 'Menunggu',
        'kept' => 'Ditolak laporannya',
        'removed' => 'Konten dihapus',
    ];

    private const MAX_RECORDS = 200;

    private const EXCERPT_LIMIT = 280;

    public function index(): View
    {
        return view('admin.discussion-moderation', ['portal' => $this->portal()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function portal(): array
    {
        /* All statuses, newest first: a handled report stays visible on the "Semua Laporan" tab. */
        $reports = ContentReport::query()
            ->whereIn('target_type', ['topic', 'reply'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_RECORDS)
            ->get();

        $topicIds = [];
        $replyIds = [];

        foreach ($reports as $report) {
            if ($report->target_type === 'topic') {
                $topicIds[] = (int) $report->target_id;
            } else {
                $replyIds[] = (int) $report->target_id;
            }
        }

        $topics = CommunityTopic::query()
            ->with(['community', 'user'])
            ->whereIn('id', array_values(array_unique($topicIds)))
            ->get()
            ->keyBy('id');

        $replies = CommunityReply::query()
            ->with(['topic.community', 'user'])
            ->whereIn('id', array_values(array_unique($replyIds)))
            ->get()
            ->keyBy('id');

        /* One grouped count instead of one query per listed report. */
        $reporters = ContentReport::query()
            ->whereIn('target_type', ['topic', 'reply'])
            ->selectRaw('target_type, target_id, count(*) as total')
            ->groupBy('target_type', 'target_id')
            ->get()
            ->mapWithKeys(static fn ($row): array => [
                $row->target_type.'#'.$row->target_id => (int) $row->getAttribute('total'),
            ])
            ->all();

        $records = [];

        foreach ($reports as $report) {
            $record = $this->record($report, $topics, $replies, $reporters);

            if ($record !== null) {
                $records[] = $record;
            }
        }

        return [
            'serverBacked' => true,
            'records' => $records,
            'counts' => $this->counts(),
            'endpoints' => [
                'dismiss' => route('admin.reports.dismiss', ['report' => '__ID__']),
                'action' => route('admin.reports.action', ['report' => '__ID__']),
                'hideTopic' => route('admin.topics.hide', ['topic' => '__ID__']),
                'restoreTopic' => route('admin.topics.restore', ['topic' => '__ID__']),
                'removeTopic' => route('admin.topics.remove', ['topic' => '__ID__']),
                'hideReply' => route('admin.replies.hide', ['reply' => '__ID__']),
                'restoreReply' => route('admin.replies.restore', ['reply' => '__ID__']),
                'removeReply' => route('admin.replies.remove', ['reply' => '__ID__']),
            ],
        ];
    }

    /**
     * One queue entry for one report.
     *
     * @param  Collection<int, CommunityTopic>  $topics
     * @param  Collection<int, CommunityReply>  $replies
     * @param  array<string, int>  $reporters  report counts keyed "topic#12" / "reply#34"
     * @return array<string, mixed>|null null when the report outlived its target
     */
    private function record(ContentReport $report, Collection $topics, Collection $replies, array $reporters): ?array
    {
        $target = $report->target_type === 'topic'
            ? $topics->get((int) $report->target_id)
            : $replies->get((int) $report->target_id);

        /* `target_id` is a polymorphic reference without a foreign key: a report can outlive its
           target. Skipping it keeps the whole queue rendering. */
        if ($target === null) {
            return null;
        }

        $topic = $target instanceof CommunityReply ? $target->topic : $target;
        $community = $topic?->community;
        $decision = $this->decision($report->status) ?? 'pending';
        $body = trim((string) $target->body);
        $author = trim((string) $target->author_name);

        if ($author === '') {
            $author = (string) ($target->user->name ?? '');
        }

        $reportedAt = CarbonImmutable::parse((string) $report->created_at)->timezone('Asia/Jakarta');
        /* locale() sets the instance translator in place and returns the same object. */
        $reportedAt->locale('id');

        return [
            'reportId' => (int) $report->id,
            'targetType' => (string) $report->target_type,
            'targetId' => (int) $report->target_id,
            'community' => (string) ($community->slug ?? ''),
            'communityName' => (string) ($community->name ?? 'Komunitas'),
            'topicTitle' => (string) ($topic->title ?? 'Topik tidak ditemukan'),
            'author' => $author,
            'excerpt' => Str::limit($body === '' ? (string) ($target->title ?? '') : $body, self::EXCERPT_LIMIT),
            'category' => self::CATEGORY_LABELS[(string) $report->reason] ?? (string) $report->reason,
            'reporters' => $reporters[$report->target_type.'#'.$report->target_id] ?? 1,
            'reportedAt' => $reportedAt->toIso8601String(),
            'timeText' => $reportedAt->translatedFormat('d M Y, H:i').' WIB',
            'decision' => $decision,
            'note' => (string) ($report->details ?? ''),
            'statusLabel' => self::STATUS_LABELS[$decision],
        ];
    }

    /**
     * Report status counters for the module's tabs, keyed by its decision vocabulary.
     *
     * @return array{pending: int, kept: int, removed: int, all: int}
     */
    private function counts(): array
    {
        $rows = ContentReport::query()
            ->whereIn('target_type', ['topic', 'reply'])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = 0;
        $kept = 0;
        $removed = 0;

        foreach ($rows as $status => $total) {
            $decision = $this->decision(ReportStatus::tryFrom((string) $status));
            $count = (int) $total;

            if ($decision === 'pending') {
                $pending += $count;
            } elseif ($decision === 'kept') {
                $kept += $count;
            } elseif ($decision === 'removed') {
                $removed += $count;
            }
        }

        return [
            'pending' => $pending,
            'kept' => $kept,
            'removed' => $removed,
            'all' => $pending + $kept + $removed,
        ];
    }

    /**
     * `content_reports.status` mapped to the queue's decision vocabulary.
     */
    private function decision(?ReportStatus $status): ?string
    {
        return match ($status) {
            ReportStatus::Pending => 'pending',
            ReportStatus::Dismissed => 'kept',
            ReportStatus::Actioned => 'removed',
            null => null,
        };
    }
}
