<?php

use App\Models\Book;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publisherReviewsFixture(): array
{
    $user = User::factory()->publisher()->create();
    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Ulasan',
    ]);

    return [$user, $profile];
}

function publisherReviewsBook(PublisherProfile $profile, array $attributes = []): Book
{
    return Book::factory()->published()->create($attributes + ['publisher_profile_id' => $profile->id]);
}

it('renders only the reviews of books owned by the authenticated publisher', function () {
    [$user, $profile] = publisherReviewsFixture();

    $book = publisherReviewsBook($profile, [
        'title' => 'Buku Kita Sendiri',
        'slug' => 'buku-kita-sendiri',
        'author_name' => 'Ayi R. Kurnia',
        'cover_path' => 'covers/B05.jpg',
    ]);

    $review = Review::factory()->create([
        'book_id' => $book->id,
        'rating' => 5,
        'comment' => 'Sangat informatif dan mudah dipahami.',
        'published_at' => '2026-05-03 22:00:00',
    ]);

    ReviewReply::factory()->create([
        'review_id' => $review->id,
        'publisher_profile_id' => $profile->id,
        'body' => 'Terima kasih atas apresiasinya.',
    ]);

    /* Another publisher's book and review must never leak into this page. */
    $foreignBook = publisherReviewsBook(PublisherProfile::factory()->approved()->create());
    Review::factory()->create(['book_id' => $foreignBook->id]);

    $this->actingAs($user)
        ->get(route('publisher.reviews'))
        ->assertOk()
        ->assertViewIs('publisher.reviews')
        ->assertViewHas('portal', function (array $portal) use ($review): bool {
            expect($portal['serverBacked'])->toBeTrue()
                ->and($portal['reviews'])->toHaveCount(1)
                ->and($portal['summary']['total'])->toBe(1)
                ->and($portal['summary']['replied'])->toBe(1)
                ->and($portal['summary']['unreplied'])->toBe(0)
                ->and($portal['summary']['averageRating'])->toBe(5.0)
                ->and($portal['summary']['ratingCounts'][5])->toBe(1)
                ->and($portal['summary']['ratingCounts'][1])->toBe(0)
                ->and($portal['endpoints']['reply'])->toContain('__ID__');

            $row = $portal['reviews'][0];

            expect($row['id'])->toBe($review->id)
                ->and($row['book'])->toBe('Buku Kita Sendiri')
                ->and($row['bookSlug'])->toBe('buku-kita-sendiri')
                ->and($row['bookAuthor'])->toBe('Ayi R. Kurnia')
                ->and($row['reviewer'])->toBe($review->user->name)
                ->and($row['rating'])->toBe(5)
                ->and($row['status'])->toBe('published')
                ->and($row['content'])->toBe('Sangat informatif dan mudah dipahami.')
                ->and($row['date'])->toBe('04 Mei 2026')
                ->and($row['cover'])->toContain('covers/B05.jpg')
                ->and($row['reply']['content'])->toBe('Terima kasih atas apresiasinya.');

            return true;
        });
});

it('renders the empty review state for a publisher without reviews', function () {
    [$user] = publisherReviewsFixture();

    $this->actingAs($user)
        ->get(route('publisher.reviews'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal): bool {
            expect($portal['reviews'])->toBe([])
                ->and($portal['summary']['total'])->toBe(0)
                ->and($portal['summary']['averageRating'])->toBeNull();

            return true;
        });
});

it('creates one reply per review and updates it on the next submission', function () {
    [$user, $profile] = publisherReviewsFixture();
    $review = Review::factory()->create(['book_id' => publisherReviewsBook($profile)->id]);

    $this->actingAs($user)
        ->postJson(route('publisher.reviews.reply', ['review' => $review->id]), [
            'body' => 'Terima kasih atas ulasannya.',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.reply.body', 'Terima kasih atas ulasannya.')
        ->assertJsonPath('data.reply.content', 'Terima kasih atas ulasannya.');

    expect(ReviewReply::query()->where('review_id', $review->id)->count())->toBe(1);

    $this->actingAs($user)
        ->postJson(route('publisher.reviews.reply', ['review' => $review->id]), [
            'body' => 'Terima kasih, revisi glosarium sedang kami siapkan.',
        ])
        ->assertOk()
        ->assertJsonPath('data.reply.body', 'Terima kasih, revisi glosarium sedang kami siapkan.');

    $replies = ReviewReply::query()->where('review_id', $review->id)->get();

    expect($replies)->toHaveCount(1)
        ->and($replies->first()->publisher_profile_id)->toBe($profile->id)
        ->and($replies->first()->body)->toBe('Terima kasih, revisi glosarium sedang kami siapkan.');
});

it('refuses a reply on a review of another publisher book', function () {
    [$user] = publisherReviewsFixture();

    $foreignReview = Review::factory()->create([
        'book_id' => publisherReviewsBook(PublisherProfile::factory()->approved()->create())->id,
    ]);

    $this->actingAs($user)
        ->postJson(route('publisher.reviews.reply', ['review' => $foreignReview->id]), ['body' => 'Halo pembaca.'])
        ->assertForbidden();

    expect(ReviewReply::query()->count())->toBe(0);

    $this->actingAs($user)
        ->postJson(route('publisher.reviews.reply', ['review' => 987654]), ['body' => 'Halo pembaca.'])
        ->assertNotFound();
});

it('validates the reply body length', function (string $body) {
    [$user, $profile] = publisherReviewsFixture();
    $review = Review::factory()->create(['book_id' => publisherReviewsBook($profile)->id]);

    $this->actingAs($user)
        ->postJson(route('publisher.reviews.reply', ['review' => $review->id]), ['body' => $body])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');

    expect(ReviewReply::query()->count())->toBe(0);
})->with([
    'blank' => '   ',
    'too short' => 'ab',
    'too long' => str_repeat('a', 1001),
]);

it('forbids buyers and guests from the publisher reviews endpoints', function () {
    [$user, $profile] = publisherReviewsFixture();
    $review = Review::factory()->create(['book_id' => publisherReviewsBook($profile)->id]);

    $this->postJson(route('publisher.reviews.reply', ['review' => $review->id]), ['body' => 'Tanpa sesi.'])
        ->assertUnauthorized();

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('publisher.reviews'))->assertForbidden();
    $this->actingAs($buyer)
        ->postJson(route('publisher.reviews.reply', ['review' => $review->id]), ['body' => 'Pembeli tidak boleh.'])
        ->assertForbidden();

    $this->actingAs($user)->get(route('publisher.reviews'))->assertOk();
});
