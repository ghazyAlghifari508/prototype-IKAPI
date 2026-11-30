<?php

namespace App\Policies;

use App\Enums\BookStatus;
use App\Enums\EntitlementStatus;
use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\User;

class BookPolicy
{
    public function view(User $actor, Book $book): bool
    {
        if ($book->status === BookStatus::Published) {
            return true;
        }

        return $actor->role === UserRole::Admin || $this->owns($actor, $book);
    }

    public function create(User $actor): bool
    {
        return $this->approvedPublisher($actor);
    }

    public function update(User $actor, Book $book): bool
    {
        return $this->approvedPublisher($actor) && $this->owns($actor, $book);
    }

    public function delete(User $actor, Book $book): bool
    {
        return $this->update($actor, $book);
    }

    public function publish(User $actor, Book $book): bool
    {
        return $this->update($actor, $book);
    }

    public function moderate(User $actor, Book $book): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function bookmark(User $actor, Book $book): bool
    {
        return $this->canRead($actor, $book);
    }

    public function review(User $actor, Book $book): bool
    {
        return $this->canRead($actor, $book);
    }

    private function canRead(User $actor, Book $book): bool
    {
        return $actor->role === UserRole::Buyer
            && BookEntitlement::query()
                ->where('user_id', $actor->id)
                ->where('book_id', $book->id)
                ->where('status', EntitlementStatus::Active)
                ->exists();
    }

    private function owns(User $actor, Book $book): bool
    {
        $publisher = $actor->publisherProfile;

        return $publisher !== null && $publisher->id === $book->publisher_profile_id;
    }

    private function approvedPublisher(User $actor): bool
    {
        return $actor->role === UserRole::Publisher
            && $actor->publisherProfile?->status === PublisherStatus::Approved;
    }
}
