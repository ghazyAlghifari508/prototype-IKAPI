<?php

use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\ContentReport;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * One pending report on a review, as the buyer reporting flow creates it.
 */
function reviewModerationReport(Review $review, string $reason = 'spam', ?string $details = null, int $minutesAgo = 0): ContentReport
{
    $report = ContentReport::factory()
        ->forReview($review)
        ->create([
            'reporter_user_id' => User::factory()->buyer()->create()->id,
            'reason' => $reason,
            'details' => $details,
        ]);

    if ($minutesAgo > 0) {
        $report->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
    }

    return $report;
}

it('queues only reviews with pending reports, newest report first', function () {
    $newer = Review::factory()->create(['comment' => 'Komentar terbaru yang dilaporkan.']);
    $older = Review::factory()->create(['comment' => 'Komentar lama yang dilaporkan.']);
    $handledOnly = Review::factory()->create();
    Review::factory()->create();

    $newerReport = reviewModerationReport($newer, 'spam', 'Promo judi online.', 10);
    reviewModerationReport($older, 'abuse', 'Kata kasar.', 600);
    ContentReport::factory()->forReview($handledOnly)->dismissed()->create();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->assertViewIs('admin.review-moderation')
        ->assertSee('window.IKAPI_P9_DATA', false);

    $portal = $response->viewData('portal');

    expect($portal['serverBacked'])->toBeTrue()
        ->and(array_column($portal['records'], 'reviewId'))->toBe([$newer->id, $older->id]);

    $first = $portal['records'][0];

    expect($first['key'])->toBe('mod-'.$newer->id)
        ->and($first['id'])->toBe('MOD-'.$newer->id)
        ->and($first['reportIds'])->toBe([$newerReport->id])
        ->and($first['user'])->toBe($newer->user->name)
        ->and($first['handle'])->toBe('@'.strstr($newer->user->email, '@', true))
        ->and($first['book'])->toBe($newer->book->title)
        ->and($first['author'])->toBe($newer->book->author_name)
        ->and($first['publisher'])->toBe($newer->book->publisherProfile->publisher_name)
        ->and($first['cover'])->toBe($newer->book->cover_path)
        ->and($first['rating'])->toBe($newer->rating)
        ->and($first['category'])->toBe('Spam & Promosi Eksternal')
        ->and($first['reporters'])->toBe(1)
        ->and($first['comment'])->toBe('Komentar terbaru yang dilaporkan.')
        ->and($first['notes'])->toBe('Promo judi online.')
        ->and($first['decision'])->toBe('new')
        ->and($first['reportedAt'])->toStartWith('20')
        ->and($first['timeText'])->not->toBe('')
        ->and($first['reply'])->toBeNull();
});

it('counts every pending report and labels the newest reason', function () {
    $review = Review::factory()->create();

    $oldest = reviewModerationReport($review, 'privacy', null, 300);
    $middle = reviewModerationReport($review, 'abuse', null, 120);
    $newest = reviewModerationReport($review, 'hate', null, 30);
    /* A handled report of the same review is neither counted nor listed. */
    ContentReport::factory()->forReview($review)->actioned()->create();

    $portal = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->viewData('portal');

    expect($portal['records'])->toHaveCount(1);

    $record = $portal['records'][0];

    expect($record['reporters'])->toBe(3)
        ->and($record['reportIds'])->toBe([$newest->id, $middle->id, $oldest->id])
        ->and($record['category'])->toBe('Ujaran Kebencian');
});

it('maps unknown reasons to the fallback category', function () {
    $review = Review::factory()->create();
    reviewModerationReport($review, 'metadata', null, 5);

    $portal = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->viewData('portal');

    expect($portal['records'][0]['category'])->toBe('Lainnya');
});

it('includes the publisher reply when the publisher answered', function () {
    $answered = Review::factory()->create();
    $unanswered = Review::factory()->create();

    reviewModerationReport($answered, 'spam', null, 20);
    reviewModerationReport($unanswered, 'spam', null, 10);

    $reply = ReviewReply::factory()->create([
        'review_id' => $answered->id,
        'publisher_profile_id' => $answered->book->publisher_profile_id,
        'body' => 'Terima kasih atas masukannya, sudah kami perbaiki.',
    ]);

    $portal = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->viewData('portal');

    $records = collect($portal['records'])->keyBy('reviewId');

    expect($records[$answered->id]['reply'])->toBe([
        'publisher' => $answered->book->publisherProfile->publisher_name,
        'text' => $reply->body,
    ])->and($records[$unanswered->id]['reply'])->toBeNull();
});

it('renders an empty queue, not demo rows, for a fresh administrator', function () {
    $portal = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->assertDontSee('Rian Pratama')
        ->assertDontSee('MOD-2026-089')
        ->viewData('portal');

    expect($portal['records'])->toBe([])
        ->and($portal['serverBacked'])->toBeTrue();
});

it('exposes the mutation endpoints the queue buttons call', function () {
    $review = Review::factory()->create();
    $report = reviewModerationReport($review, 'spam', null, 5);

    $portal = $this->actingAs($this->admin)
        ->get(route('admin.review-moderation'))
        ->assertOk()
        ->viewData('portal');

    $endpoints = $portal['endpoints'];

    expect(array_keys($endpoints))->toBe(['dismiss', 'action', 'hide', 'restore', 'remove']);

    foreach ($endpoints as $template) {
        expect($template)->toContain('__ID__');
    }

    expect(str_replace('__ID__', (string) $report->id, $endpoints['dismiss']))
        ->toBe(route('admin.reports.dismiss', ['report' => $report->id]))
        ->and(str_replace('__ID__', (string) $report->id, $endpoints['action']))
        ->toBe(route('admin.reports.action', ['report' => $report->id]))
        ->and(str_replace('__ID__', (string) $review->id, $endpoints['remove']))
        ->toBe(route('admin.reviews.remove', ['review' => $review->id]));
});

it('drops a review from the queue once every report is handled', function () {
    $review = Review::factory()->create();
    $first = reviewModerationReport($review, 'spam', 'Promo.', 30);
    $second = reviewModerationReport($review, 'abuse', 'Kasar.', 20);

    $queue = function (): array {
        return $this->actingAs($this->admin)
            ->get(route('admin.review-moderation'))
            ->assertOk()
            ->viewData('portal')['records'];
    };

    expect($queue())->toHaveCount(1)
        ->and($queue()[0]['reportIds'])->toBe([$second->id, $first->id]);

    /* "Pertahankan": the queue's keep button dismisses every pending report of the review. */
    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.dismiss', ['report' => $first->id]))
        ->assertOk();

    expect($queue())->toHaveCount(1)
        ->and($queue()[0]['reportIds'])->toBe([$second->id])
        ->and($queue()[0]['reporters'])->toBe(1);

    /* "Hapus Komentar": the remove button actions the remaining report and removes the review. */
    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $second->id]))
        ->assertOk();

    expect($queue())->toBe([])
        ->and($first->refresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($second->refresh()->status)->toBe(ReportStatus::Actioned)
        ->and($review->refresh()->status)->toBe(ReviewStatus::Removed);
});

it('denies non-administrators', function () {
    $this->actingAs(User::factory()->buyer()->create())
        ->get(route('admin.review-moderation'))
        ->assertForbidden();

    $this->actingAs(User::factory()->publisher()->create())
        ->get(route('admin.review-moderation'))
        ->assertForbidden();
});
