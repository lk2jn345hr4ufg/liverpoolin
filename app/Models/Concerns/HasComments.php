<?php

namespace App\Models\Concerns;

use App\Models\Comment;

trait HasComments
{
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** Одобренные комментарии верхнего уровня с ответами — для страницы. */
    public function approvedThreads()
    {
        return $this->comments()
            ->approved()
            ->whereNull('parent_id')
            ->with('replies')
            ->oldest()
            ->get();
    }

    public function approvedCommentsCount(): int
    {
        try {
            return $this->comments()->approved()->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
