<?php

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\NewsArticle;
use App\Models\User;

class NewsArticlePolicy
{
    public function view(User $actor, NewsArticle $article): bool
    {
        return $article->status === ContentStatus::Published || $actor->role === UserRole::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, NewsArticle $article): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function delete(User $actor, NewsArticle $article): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function publish(User $actor, NewsArticle $article): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }
}
