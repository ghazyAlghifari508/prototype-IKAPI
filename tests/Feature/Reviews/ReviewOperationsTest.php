<?php

use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;
use App\Support\Reviews\ReviewOperations;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| FL5 / C-19 reviews (owner: Falih).
| Runs only on the disposable `_test` database through the B4 guard (RefreshDatabase).
|
| Deliberately NOT covered because they are not implemented (open requirements, falih.md section 15):
| the 4-dimension evaluation (D-11) and the smart content filter.
*/

uses(RefreshDatabase::class);

function reviewBook(array $attributes = []): Book
{
    return Book::factory()->published()->create(array_merge([
        'slug' => 'buku-ulas-'.fake()->unique()->numerify('####'),
    ], $attributes));
}

/** A buyer who owns a fresh book. @return array{0: User, 1: Book} */
function reviewerWithBook(): array
{
    $buyer = User::factory()->buyer()->create();
    $book = reviewBook();
    BookEntitlement::factory()->create(['user_id' => $buyer->id, 'book_id' => $book->id]);

    return [$buyer, $book];
}

function postReview(User $buyer, Book $book, array $payload)
{
    return test()->actingAs($buyer)->postJson(route('reviews.store', $book->slug), $payload);
}

describe('creating a review', function () {
    it('lets a buyer with an active entitlement review the book', function () {
        [$buyer, $book] = reviewerWithBook();

        postReview($buyer, $book, ['rating' => 5, 'comment' => 'Bagus sekali.'])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('review.comment', 'Bagus sekali.')
            ->assertJsonPath('review.status', 'published');

        $review = Review::where('user_id', $buyer->id)->firstOrFail();

        expect($review->book_id)->toBe($book->id)
            ->and($review->status)->toBe(ReviewStatus::Published)
            ->and($review->published_at)->not->toBeNull();
    });

    it('accepts a rating without text', function () {
        [$buyer, $book] = reviewerWithBook();

        postReview($buyer, $book, ['rating' => 4])->assertCreated();

        expect(Review::first()->comment)->toBeNull();
    });

    it('treats a blank comment as a rating only', function () {
        [$buyer, $book] = reviewerWithBook();

        postReview($buyer, $book, ['rating' => 4, 'comment' => "   \n  "])->assertCreated();

        expect(Review::first()->comment)->toBeNull();
    });

    it('rejects a second review of the same book with 409 and keeps a single row', function () {
        [$buyer, $book] = reviewerWithBook();

        postReview($buyer, $book, ['rating' => 5, 'comment' => 'Pertama'])->assertCreated();
        postReview($buyer, $book, ['rating' => 1, 'comment' => 'Kedua'])
            ->assertStatus(409)
            ->assertJson(['ok' => false, 'code' => 'already_reviewed']);

        expect(Review::count())->toBe(1)->and(Review::first()->comment)->toBe('Pertama');
    });

    it('lets two buyers review the same book and one buyer review two books', function () {
        [$a, $book] = reviewerWithBook();
        $b = User::factory()->buyer()->create();
        BookEntitlement::factory()->create(['user_id' => $b->id, 'book_id' => $book->id]);
        $other = reviewBook();
        BookEntitlement::factory()->create(['user_id' => $a->id, 'book_id' => $other->id]);

        postReview($a, $book, ['rating' => 5])->assertCreated();
        postReview($b, $book, ['rating' => 3])->assertCreated();
        postReview($a, $other, ['rating' => 4])->assertCreated();

        expect(Review::count())->toBe(3);
    });

    it('rejects an invalid rating or comment', function (array $payload, string $field) {
        [$buyer, $book] = reviewerWithBook();

        postReview($buyer, $book, $payload)->assertStatus(422)->assertJsonValidationErrors($field);

        expect(Review::count())->toBe(0);
    })->with([
        'missing rating' => [['comment' => 'x'], 'rating'],
        'zero' => [['rating' => 0], 'rating'],
        'six' => [['rating' => 6], 'rating'],
        'negative' => [['rating' => -1], 'rating'],
        'text' => [['rating' => 'lima'], 'rating'],
        'decimal' => [['rating' => 4.5], 'rating'],
        'too long comment' => [['rating' => 5, 'comment' => str_repeat('a', 1001)], 'comment'],
        'array comment' => [['rating' => 5, 'comment' => ['x']], 'comment'],
    ]);

    it('accepts the boundary ratings and a comment of exactly the maximum length', function () {
        $comment = str_repeat('a', ReviewOperations::COMMENT_MAX_LENGTH);

        foreach ([1, 5] as $rating) {
            [$buyer, $book] = reviewerWithBook();
            postReview($buyer, $book, ['rating' => $rating, 'comment' => $comment])->assertCreated();
        }

        expect(Review::count())->toBe(2);
    });

    it('ignores user, book, status and order item sent by the browser', function () {
        [$buyer, $book] = reviewerWithBook();
        $other = User::factory()->buyer()->create();
        $otherBook = reviewBook();

        postReview($buyer, $book, [
            'rating' => 5,
            'user_id' => $other->id,
            'book_id' => $otherBook->id,
            'status' => 'hidden',
            'order_item_id' => 999,
            'published_at' => '2000-01-01',
        ])->assertCreated();

        $review = Review::firstOrFail();

        expect($review->user_id)->toBe($buyer->id)
            ->and($review->book_id)->toBe($book->id)
            ->and($review->status)->toBe(ReviewStatus::Published)
            ->and($review->order_item_id)->toBeNull()
            ->and($review->published_at->year)->not->toBe(2000);
    });

    it('is refused without an active entitlement and writes nothing', function (string $case) {
        $buyer = User::factory()->buyer()->create();
        $book = reviewBook();

        match ($case) {
            'none' => null,
            'revoked' => BookEntitlement::factory()->revoked()->create(['user_id' => $buyer->id, 'book_id' => $book->id]),
            'someone_else' => BookEntitlement::factory()->create(['user_id' => User::factory()->buyer()->create()->id, 'book_id' => $book->id]),
        };

        postReview($buyer, $book, ['rating' => 5])
            ->assertForbidden()
            ->assertJson(['ok' => false, 'code' => 'no_entitlement']);

        expect(Review::count())->toBe(0);
    })->with(['none', 'revoked', 'someone_else']);

    it('refuses publishers and administrators', function (string $role) {
        $user = User::factory()->{$role}()->create();
        $book = reviewBook();

        postReview($user, $book, ['rating' => 5])->assertForbidden();

        expect(Review::count())->toBe(0);
    })->with(['publisher', 'admin']);

    it('answers 404 for an unknown book and hides unpublished ones', function () {
        $buyer = User::factory()->buyer()->create();
        $draft = reviewBook(['status' => 'draft']);

        $this->actingAs($buyer)->postJson(route('reviews.store', 'tidak-ada'), ['rating' => 5])->assertNotFound();
        postReview($buyer, $draft, ['rating' => 5])->assertNotFound();
    });

    it('lets an owner review a book that was taken down afterwards', function () {
        [$buyer, $book] = reviewerWithBook();
        $book->update(['status' => 'taken_down']);

        postReview($buyer, $book, ['rating' => 4])->assertCreated();
    });

    it('requires authentication', function () {
        $book = reviewBook();

        $this->postJson(route('reviews.store', $book->slug), ['rating' => 5])->assertUnauthorized();
    });

    it('keeps a review after the entitlement is revoked but does not allow a new one', function () {
        [$buyer, $book] = reviewerWithBook();
        postReview($buyer, $book, ['rating' => 5])->assertCreated();

        BookEntitlement::where('user_id', $buyer->id)->update(['status' => 'revoked']);

        expect(Review::count())->toBe(1);

        $second = reviewBook();
        postReview($buyer, $second, ['rating' => 5])->assertForbidden();
    });
});

describe('editing a review', function () {
    it('lets the author change rating and text', function () {
        $review = Review::factory()->create(['rating' => 3, 'comment' => 'Biasa']);

        $this->actingAs($review->user)
            ->putJson(route('reviews.update', $review->id), ['rating' => 5, 'comment' => 'Ternyata bagus'])
            ->assertOk()
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('review.comment', 'Ternyata bagus');

        expect($review->fresh()->rating)->toBe(5)->and(Review::count())->toBe(1);
    });

    it('does not republish a review hidden by a moderator', function () {
        $review = Review::factory()->hidden()->create(['rating' => 3]);

        $this->actingAs($review->user)
            ->putJson(route('reviews.update', $review->id), ['rating' => 5, 'status' => 'published'])
            ->assertOk();

        expect($review->fresh()->status)->toBe(ReviewStatus::Hidden)->and($review->fresh()->rating)->toBe(5);
    });

    it('freezes a review removed by a moderator', function () {
        $review = Review::factory()->removed()->create(['rating' => 3, 'comment' => 'Asli']);

        $this->actingAs($review->user)
            ->putJson(route('reviews.update', $review->id), ['rating' => 5, 'comment' => 'Diubah'])
            ->assertForbidden()
            ->assertJson(['ok' => false, 'code' => 'review_locked']);

        expect($review->fresh()->rating)->toBe(3)->and($review->fresh()->comment)->toBe('Asli');
    });

    it('answers 404 for a review that belongs to someone else and changes nothing', function () {
        $review = Review::factory()->create(['rating' => 3]);
        $intruder = User::factory()->buyer()->create();

        $this->actingAs($intruder)->putJson(route('reviews.update', $review->id), ['rating' => 1])->assertNotFound();

        expect($review->fresh()->rating)->toBe(3);
    });

    it('rejects invalid input', function () {
        $review = Review::factory()->create(['rating' => 3]);

        $this->actingAs($review->user)->putJson(route('reviews.update', $review->id), ['rating' => 9])
            ->assertStatus(422)->assertJsonValidationErrors('rating');

        expect($review->fresh()->rating)->toBe(3);
    });

    it('requires authentication', function () {
        $review = Review::factory()->create();

        $this->putJson(route('reviews.update', $review->id), ['rating' => 1])->assertUnauthorized();
    });
});

describe('deleting a review', function () {
    it('removes the authors own review, and a second delete is harmless', function () {
        $review = Review::factory()->create();

        $this->actingAs($review->user)->deleteJson(route('reviews.destroy', $review->id))
            ->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($review->user)->deleteJson(route('reviews.destroy', $review->id))->assertOk();

        expect(Review::count())->toBe(0);
    });

    it('lets the author write a new review after deleting the old one', function () {
        [$buyer, $book] = reviewerWithBook();
        postReview($buyer, $book, ['rating' => 2])->assertCreated();
        $this->actingAs($buyer)->deleteJson(route('reviews.destroy', Review::first()->id))->assertOk();

        postReview($buyer, $book, ['rating' => 5])->assertCreated();

        expect(Review::count())->toBe(1)->and(Review::first()->rating)->toBe(5);
    });

    it('never removes another buyers review', function () {
        $review = Review::factory()->create();
        $intruder = User::factory()->buyer()->create();

        $this->actingAs($intruder)->deleteJson(route('reviews.destroy', $review->id))->assertOk();

        expect(Review::whereKey($review->id)->exists())->toBeTrue();
    });

    it('does not let the author delete a review removed by a moderator', function () {
        $review = Review::factory()->removed()->create();

        $this->actingAs($review->user)->deleteJson(route('reviews.destroy', $review->id))
            ->assertForbidden()->assertJson(['code' => 'review_locked']);

        expect(Review::whereKey($review->id)->exists())->toBeTrue();
    });

    it('takes the publisher reply with it', function () {
        $review = Review::factory()->create();
        ReviewReply::factory()->create(['review_id' => $review->id]);

        $this->actingAs($review->user)->deleteJson(route('reviews.destroy', $review->id))->assertOk();

        expect(ReviewReply::count())->toBe(0);
    });

    it('requires authentication', function () {
        $review = Review::factory()->create();

        $this->deleteJson(route('reviews.destroy', $review->id))->assertUnauthorized();
    });
});

describe('rating summary', function () {
    it('counts only published reviews', function () {
        $book = reviewBook();
        Review::factory()->create(['book_id' => $book->id, 'rating' => 5]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 3]);
        Review::factory()->hidden()->create(['book_id' => $book->id, 'rating' => 1]);
        Review::factory()->removed()->create(['book_id' => $book->id, 'rating' => 1]);
        Review::factory()->create(['rating' => 1]); // another book

        expect(app(ReviewOperations::class)->summary($book))->toBe(['average' => 4.0, 'count' => 2]);
    });

    it('rounds to one decimal', function () {
        $book = reviewBook();
        foreach ([5, 4, 4] as $rating) {
            Review::factory()->create(['book_id' => $book->id, 'rating' => $rating]);
        }

        expect(app(ReviewOperations::class)->summary($book)['average'])->toBe(4.3);
    });

    it('has no average for a book without public reviews', function () {
        $book = reviewBook();
        Review::factory()->hidden()->create(['book_id' => $book->id]);

        expect(app(ReviewOperations::class)->summary($book))->toBe(['average' => null, 'count' => 0]);
    });

    it('changes when a review is hidden', function () {
        $book = reviewBook();
        $low = Review::factory()->create(['book_id' => $book->id, 'rating' => 1]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 5]);

        expect(app(ReviewOperations::class)->summary($book)['average'])->toBe(3.0);

        $low->forceFill(['status' => ReviewStatus::Hidden])->save();

        expect(app(ReviewOperations::class)->summary($book))->toBe(['average' => 5.0, 'count' => 1]);
    });
});

describe('review history page', function () {
    it('lists only the signed-in buyers reviews', function () {
        $buyer = User::factory()->buyer()->create();
        $mine = Review::factory()->create(['user_id' => $buyer->id, 'book_id' => reviewBook(['title' => 'Buku Saya'])->id]);
        Review::factory()->create(['book_id' => reviewBook(['title' => 'Buku Orang Lain'])->id]);

        $this->actingAs($buyer)->get(route('reviews'))
            ->assertOk()
            ->assertViewIs('buyer.reviews.index')
            ->assertViewHas('reviews', fn (array $reviews) => count($reviews) === 1 && $reviews[0]['id'] === $mine->id)
            ->assertSee('Buku Saya')
            ->assertDontSee('Buku Orang Lain');
    });

    it('shows the author their hidden and removed reviews with the right flags', function () {
        $buyer = User::factory()->buyer()->create();
        Review::factory()->hidden()->create(['user_id' => $buyer->id]);
        Review::factory()->removed()->create(['user_id' => $buyer->id]);

        $this->actingAs($buyer)->get(route('reviews'))
            ->assertViewHas('reviews', function (array $reviews) {
                $byStatus = collect($reviews)->keyBy('status');

                return count($reviews) === 2
                    && $byStatus['hidden']['editable'] === true
                    && $byStatus['removed']['editable'] === false;
            });
    });

    it('serves an empty list to a buyer without reviews', function () {
        $buyer = User::factory()->buyer()->create();

        $this->actingAs($buyer)->get(route('reviews'))
            ->assertOk()
            ->assertViewHas('reviews', [])
            // Relative path, exactly (see the reader test for why).
            ->assertSee('"reviewsUrl":'.json_encode(route('reviews', absolute: false)), false);
    });

    it('cannot be broken out of by a review text or a book title', function () {
        $buyer = User::factory()->buyer()->create();
        Review::factory()->create([
            'user_id' => $buyer->id,
            'book_id' => reviewBook(['title' => '</script><script>alert(2)</script>'])->id,
            'comment' => '</script><script>alert(1)</script>',
        ]);

        $this->actingAs($buyer)->get(route('reviews'))
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false)
            ->assertDontSee('</script><script>alert(2)', false);
    });

    it('requires authentication', function () {
        $this->get(route('reviews'))->assertRedirect();
    });
});
