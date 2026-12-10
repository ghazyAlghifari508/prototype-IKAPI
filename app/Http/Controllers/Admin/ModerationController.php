<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use App\Models\Review;
use App\Services\Admin\AdminAudit;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Content moderation actions for the administrator portal (Pengawasan Katalog, Moderasi Ulasan).
 *
 * One report is dismissed or actioned at a time; actioning a report applies the matching domain
 * decision (book taken down, review removed) inside the same transaction and records both the
 * report handler and one audit row. Every decision is idempotent from the outside: a report that is
 * no longer pending returns 409 instead of silently re-applying.
 */
class ModerationController extends Controller
{
    public function __construct(private readonly AdminAudit $audit) {}

    public function dismissReport(Request $request, ContentReport $report): JsonResponse
    {
        $this->assertPending($report);

        $report->forceFill([
            'status' => ReportStatus::Dismissed,
            'handled_by_user_id' => $request->user()?->id,
            'handled_at' => now(),
        ])->save();

        $this->audit->record(
            $request->user(),
            'report.dismissed',
            'content_report',
            $report->id,
            ['target_type' => $report->target_type, 'target_id' => $report->target_id, 'reason' => $report->reason],
        );

        return $this->reportResponse($report, 'Laporan diabaikan. Tidak ada tindakan pada konten.');
    }

    public function actionReport(Request $request, ContentReport $report): JsonResponse
    {
        $this->assertPending($report);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $targetStatus = DB::transaction(function () use ($request, $report, $data): string {
            $label = match ($report->target_type) {
                'book' => $this->takeDownBookById($report->target_id, $request),
                'review' => $this->removeReviewById($report->target_id),
                'topic' => $this->removeTopicById($report->target_id),
                'reply' => $this->removeReplyById($report->target_id),
                default => abort(422, 'Jenis laporan tidak dikenal.'),
            };

            $report->forceFill([
                'status' => ReportStatus::Actioned,
                'handled_by_user_id' => $request->user()?->id,
                'handled_at' => now(),
            ])->save();

            $this->audit->record(
                $request->user(),
                'report.actioned',
                'content_report',
                $report->id,
                [
                    'target_type' => $report->target_type,
                    'target_id' => $report->target_id,
                    'note' => $data['note'] ?? null,
                    'resulting_status' => $label,
                ],
            );

            return $label;
        });

        return $this->reportResponse($report, 'Laporan ditindaklanjuti.', $targetStatus);
    }

    public function takeDownBook(Request $request, Book $book): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $label = $this->takeDownBookRecord($book, $request, $data['note'] ?? $data['reason'] ?? null);

        return response()->json([
            'ok' => true,
            'message' => 'Buku dinonaktifkan dari katalog.',
            'data' => ['book' => ['id' => $book->id, 'status' => $label]],
        ]);
    }

    public function restoreBook(Request $request, Book $book): JsonResponse
    {
        abort_if($book->status === BookStatus::Published, 409, 'Buku sudah terbit.');

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $book, $data): void {
            $book->forceFill([
                'status' => BookStatus::Published,
                'published_at' => $book->published_at ?? now(),
            ])->save();

            $this->audit->record($request->user(), 'book.restored', 'book', $book->id, [
                'title' => $book->title,
                'note' => $data['note'] ?? null,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Buku diterbitkan kembali.',
            'data' => ['book' => ['id' => $book->id, 'status' => BookStatus::Published->value]],
        ]);
    }

    public function hideReview(Request $request, Review $review): JsonResponse
    {
        return $this->setReviewStatus($request, $review, ReviewStatus::Hidden, 'review.hidden', 'Ulasan disembunyikan.');
    }

    public function restoreReview(Request $request, Review $review): JsonResponse
    {
        return $this->setReviewStatus($request, $review, ReviewStatus::Published, 'review.restored', 'Ulasan ditampilkan kembali.');
    }

    public function removeReview(Request $request, Review $review): JsonResponse
    {
        return $this->setReviewStatus($request, $review, ReviewStatus::Removed, 'review.removed', 'Ulasan dihapus dari katalog.');
    }

    private function setReviewStatus(Request $request, Review $review, ReviewStatus $status, string $action, string $message): JsonResponse
    {
        abort_if($review->status === $status, 409, 'Status ulasan sudah seperti itu.');

        DB::transaction(function () use ($request, $review, $status, $action): void {
            $review->forceFill(['status' => $status])->save();

            $this->audit->record($request->user(), $action, 'review', $review->id, [
                'book_id' => $review->book_id,
                'rating' => $review->rating,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['review' => ['id' => $review->id, 'status' => $status->value]],
        ]);
    }

    /**
     * Takes one book down and audits it. Shared by the direct action and the report action.
     */
    private function takeDownBookRecord(Book $book, Request $request, ?string $note = null): string
    {
        abort_if($book->status === BookStatus::TakenDown, 409, 'Buku sudah nonaktif.');

        DB::transaction(function () use ($book, $request, $note): void {
            $book->forceFill(['status' => BookStatus::TakenDown])->save();

            $this->audit->record($request->user(), 'book.taken_down', 'book', $book->id, [
                'title' => $book->title,
                'publisher_profile_id' => $book->publisher_profile_id,
                'note' => $note,
            ]);
        });

        return BookStatus::TakenDown->value;
    }

    /**
     * @return string the resulting book status
     */
    private function takeDownBookById(int $bookId, Request $request): string
    {
        $book = Book::query()->findOrFail($bookId);

        return $this->takeDownBookRecord($book, $request);
    }

    public function hideTopic(Request $request, CommunityTopic $topic): JsonResponse
    {
        return $this->setTopicStatus($request, $topic, CommunityTopic::STATUS_HIDDEN, 'community_topic.hidden', 'Topik diskusi disembunyikan.');
    }

    public function restoreTopic(Request $request, CommunityTopic $topic): JsonResponse
    {
        return $this->setTopicStatus($request, $topic, CommunityTopic::STATUS_PUBLISHED, 'community_topic.restored', 'Topik diskusi ditampilkan kembali.');
    }

    public function removeTopic(Request $request, CommunityTopic $topic): JsonResponse
    {
        return $this->setTopicStatus($request, $topic, CommunityTopic::STATUS_REMOVED, 'community_topic.removed', 'Topik diskusi dihapus.');
    }

    public function hideReply(Request $request, CommunityReply $reply): JsonResponse
    {
        return $this->setReplyStatus($request, $reply, CommunityReply::STATUS_HIDDEN, 'community_reply.hidden', 'Balasan disembunyikan.');
    }

    public function restoreReply(Request $request, CommunityReply $reply): JsonResponse
    {
        return $this->setReplyStatus($request, $reply, CommunityReply::STATUS_PUBLISHED, 'community_reply.restored', 'Balasan ditampilkan kembali.');
    }

    public function removeReply(Request $request, CommunityReply $reply): JsonResponse
    {
        return $this->setReplyStatus($request, $reply, CommunityReply::STATUS_REMOVED, 'community_reply.removed', 'Balasan dihapus.');
    }

    private function setTopicStatus(Request $request, CommunityTopic $topic, string $status, string $action, string $message): JsonResponse
    {
        abort_if($topic->status === $status, 409, 'Status topik sudah seperti itu.');

        DB::transaction(function () use ($request, $topic, $status, $action): void {
            $topic->forceFill(['status' => $status])->save();

            $this->audit->record($request->user(), $action, 'community_topic', $topic->id, [
                'title' => $topic->title,
                'community_id' => $topic->community_id,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['topic' => ['id' => $topic->id, 'status' => $status]],
        ]);
    }

    private function setReplyStatus(Request $request, CommunityReply $reply, string $status, string $action, string $message): JsonResponse
    {
        abort_if($reply->status === $status, 409, 'Status balasan sudah seperti itu.');

        DB::transaction(function () use ($request, $reply, $status, $action): void {
            $reply->forceFill(['status' => $status])->save();

            $this->audit->record($request->user(), $action, 'community_reply', $reply->id, [
                'topic_id' => $reply->topic_id,
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['reply' => ['id' => $reply->id, 'status' => $status]],
        ]);
    }

    /**
     * @return string the resulting topic status
     */
    private function removeTopicById(int $topicId): string
    {
        $topic = CommunityTopic::query()->findOrFail($topicId);
        $topic->forceFill(['status' => CommunityTopic::STATUS_REMOVED])->save();

        return CommunityTopic::STATUS_REMOVED;
    }

    /**
     * @return string the resulting reply status
     */
    private function removeReplyById(int $replyId): string
    {
        $reply = CommunityReply::query()->findOrFail($replyId);
        $reply->forceFill(['status' => CommunityReply::STATUS_REMOVED])->save();

        return CommunityReply::STATUS_REMOVED;
    }

    /**
     * @return string the resulting review status
     */
    private function removeReviewById(int $reviewId): string
    {
        $review = Review::query()->findOrFail($reviewId);

        $review->forceFill(['status' => ReviewStatus::Removed])->save();

        return ReviewStatus::Removed->value;
    }

    private function assertPending(ContentReport $report): void
    {
        abort_unless(
            $report->status === ReportStatus::Pending,
            409,
            'Laporan ini sudah ditangani.',
        );
    }

    private function reportResponse(ContentReport $report, string $message, ?string $targetStatus = null): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => [
                'report' => [
                    'id' => $report->id,
                    'status' => $report->status->value,
                    'handled_at' => $report->handled_at === null
                        ? null
                        : CarbonImmutable::parse((string) $report->handled_at)->toIso8601String(),
                ],
                'target_status' => $targetStatus,
            ],
        ]);
    }
}
