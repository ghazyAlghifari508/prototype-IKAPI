<?php

namespace App\Policies;

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\User;

class ReviewReplyPolicy
{
    public function create(User $actor, Review $review): bool
    {
        return $this->ownsReviewBook($actor, $review);
    }

    public function update(User $actor, ReviewReply $reply): bool
    {
        $publisher = $actor->publisherProfile;

        return $actor->role === UserRole::Publisher
            && $publisher !== null
            && $publisher->status === PublisherStatus::Approved
            && $reply->publisher_profile_id === $publisher->id;
    }

    public function delete(User $actor, ReviewReply $reply): bool
    {
        return $this->update($actor, $reply);
    }

    public function moderate(User $actor, ReviewReply $reply): bool
    {
        return $actor->role === UserRole::Admin;
    }

    private function ownsReviewBook(User $actor, Review $review): bool
    {
        $publisher = $actor->publisherProfile;
        $book = $review->book;

        return $actor->role === UserRole::Publisher
            && $publisher !== null
            && $publisher->status === PublisherStatus::Approved
            && $book !== null
            && $book->publisher_profile_id === $publisher->id;
    }
}
