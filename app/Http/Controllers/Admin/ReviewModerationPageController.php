<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ContentReport;
use App\Models\Review;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Administrator "Moderasi Ulasan & Komentar" page. The queue is derived from the pending
 * `content_reports` rows that target a review, joined to the real review, buyer, book and
 * publisher reply rows, so every listed comment exists in the database.
 */
class ReviewModerationPageController extends Controller
{
    /**
     * Buyer report reason (resources/js/ikapi/buyer/detail.js) mapped to the queue category.
     */
    private const CATEGORY_LABELS = [
        'spam' => 'Spam & Promosi Eksternal',
        'abuse' => 'Kata Kasar & Provokasi',
        'hate' => 'Ujaran Kebencian',
        'privacy' => 'Informasi Pribadi',
        'other' => 'Lainnya',
    ];

    public function index(): View
    {
        return view('admin.review-moderation', ['portal' => $this->portal()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function portal(): array
    {
        /* Newest report first; grouped so one entry is produced per reported review. */
        $reports = ContentReport::query()
            ->where('target_type', 'review')
            ->where('status', ReportStatus::Pending)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('target_id');

        $reviews = Review::query()
            ->with(['user', 'book.publisherProfile', 'reply.publisherProfile'])
            ->whereIn('id', $reports->keys()->map(static fn ($id): int => (int) $id)->all())
            ->get()
            ->keyBy('id');

        $records = [];

        foreach ($reports as $reviewId => $group) {
            $review = $reviews->get((int) $reviewId);

            /* A report can outlive its target; skip it instead of breaking the whole queue. */
            if (! $review instanceof Review) {
                continue;
            }

            $records[] = $this->record($review, $group);
        }

        return [
            'serverBacked' => true,
            'records' => $records,
            'endpoints' => [
                'dismiss' => route('admin.reports.dismiss', ['report' => '__ID__']),
                'action' => route('admin.reports.action', ['report' => '__ID__']),
                'hide' => route('admin.reviews.hide', ['review' => '__ID__']),
                'restore' => route('admin.reviews.restore', ['review' => '__ID__']),
                'remove' => route('admin.reviews.remove', ['review' => '__ID__']),
            ],
        ];
    }

    /**
     * @param  Collection<int, ContentReport>  $group  pending reports for one review, newest first
     * @return array<string, mixed>
     */
    private function record(Review $review, Collection $group): array
    {
        $latest = $group->first();
        $reportedAt = CarbonImmutable::parse((string) $latest->created_at)->timezone('Asia/Jakarta');
        /* locale() sets the instance translator in place and returns the same object. */
        $reportedAt->locale('id');
        $book = $review->book;
        $reply = $review->reply;
        $local = strstr((string) ($review->user->email ?? ''), '@', true);

        return [
            'key' => 'mod-'.$review->id,
            'id' => 'MOD-'.$review->id,
            'reviewId' => (int) $review->id,
            'reportIds' => $group->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all(),
            'user' => (string) ($review->user->name ?? 'Pengguna'),
            'handle' => '@'.($local === false || $local === '' ? 'pengguna' : $local),
            'book' => (string) ($book->title ?? ''),
            'author' => (string) ($book->author_name ?? ''),
            'publisher' => (string) ($book->publisherProfile->publisher_name ?? ''),
            'cover' => (string) ($book->cover_path ?? ''),
            'rating' => (int) $review->rating,
            'category' => self::CATEGORY_LABELS[(string) $latest->reason] ?? 'Lainnya',
            'reporters' => $group->count(),
            'reportedAt' => $reportedAt->toIso8601String(),
            'timeText' => $reportedAt->greaterThan(CarbonImmutable::now()->subDay())
                ? $reportedAt->diffForHumans()
                : $reportedAt->translatedFormat('d M Y, H:i').' WIB',
            'comment' => (string) ($review->comment ?? ''),
            'reply' => $reply === null ? null : [
                'publisher' => (string) ($reply->publisherProfile->publisher_name ?? ''),
                'text' => (string) $reply->body,
            ],
            'notes' => (string) ($latest->details ?? ''),
            'decision' => 'new',
        ];
    }
}
