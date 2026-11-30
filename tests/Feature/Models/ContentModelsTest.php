<?php

use App\Enums\ContentStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Review;
use App\Models\ReviewReply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Models\Concerns\CreatesModelFixtures;

uses(RefreshDatabase::class, CreatesModelFixtures::class);

it('links reviews to author, book and one publisher reply', function () {
    $buyer = $this->makeUser('reviewer@test.local');
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $review = $this->makeReview($buyer, $book, 4);
    DB::table('review_replies')->insert([
        'review_id' => $review,
        'publisher_profile_id' => $publisher,
        'body' => 'Terima kasih atas ulasannya.',
    ]);

    $model = Review::with('reply')->findOrFail($review);

    expect($model->user->id)->toBe($buyer)
        ->and($model->book->id)->toBe($book)
        ->and($model->rating)->toBeInt()->toBe(4)
        ->and($model->status)->toBe(ReviewStatus::Published)
        ->and($model->reply->body)->toBe('Terima kasih atas ulasannya.')
        ->and($model->reply->publisherProfile->id)->toBe($publisher)
        ->and(ReviewReply::findOrFail($model->reply->id)->review->id)->toBe($review);
});

it('scopes visible reviews without hiding moderated ones from admin queries', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $publishedBook = $this->makeBook($publisher, 'review-published');
    $hiddenBook = $this->makeBook($publisher, 'review-hidden');
    $published = $this->makeReview($buyer, $publishedBook, 5, 'published');
    $this->makeReview($buyer, $hiddenBook, 1, 'hidden');

    expect(Review::visible()->pluck('id')->all())->toBe([$published])
        ->and(Review::count())->toBe(2)
        ->and(Review::where('status', 'hidden')->firstOrFail()->status)->toBe(ReviewStatus::Hidden);
});

it('links content reports to reporter and handler', function () {
    $reporter = $this->makeUser('reporter@test.local');
    $admin = $this->makeUser('moderator@test.local');
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('content_reports')->insert([
        'reporter_user_id' => $reporter,
        'target_type' => 'book',
        'target_id' => $book,
        'reason' => 'copyright',
        'status' => 'actioned',
        'handled_by_user_id' => $admin,
        'handled_at' => now(),
    ]);
    DB::table('content_reports')->insert([
        'reporter_user_id' => $reporter,
        'target_type' => 'review',
        'target_id' => 999,
        'reason' => 'spam',
    ]);

    $handled = ContentReport::where('status', 'actioned')->firstOrFail();

    expect($handled->reporter->id)->toBe($reporter)
        ->and($handled->handler->id)->toBe($admin)
        ->and($handled->target_id)->toBeInt()->toBe($book)
        ->and(ContentReport::pending()->count())->toBe(1)
        ->and(ContentReport::pending()->first()->status)->toBe(ReportStatus::Pending);
});

it('casts content status and scopes published agenda and news', function () {
    $admin = $this->makeUser('content-admin@test.local');
    $publishedEvent = $this->makeEvent('agenda-published', 3, 'published');
    $draftEvent = $this->makeEvent('agenda-draft', 5, 'draft');
    DB::table('events')->where('id', $publishedEvent)->update(['created_by_user_id' => $admin]);
    $this->makeArticle('berita-published', 'published');
    $this->makeArticle('berita-draft', 'draft');

    $model = Event::findOrFail($publishedEvent);

    expect($model->status)->toBe(ContentStatus::Published)
        ->and($model->creator->id)->toBe($admin)
        ->and(Event::published()->pluck('id')->all())->toBe([$publishedEvent])
        ->and(Event::upcoming()->pluck('id')->all())->toBe([$publishedEvent, $draftEvent])
        ->and(NewsArticle::published()->pluck('slug')->all())->toBe(['berita-published'])
        ->and(NewsArticle::firstOrFail()->status)->toBe(ContentStatus::Published);
});
