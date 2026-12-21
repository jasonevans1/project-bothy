<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Member;
use App\Models\User;

class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $this->member($user, $comment)?->id === $comment->member_id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        $member = $this->member($user, $comment);

        return $member !== null && ($member->isOrganizer() || $member->id === $comment->member_id);
    }

    /** Null when the idea is soft-deleted: its comments are hidden with it. */
    private function member(User $user, Comment $comment): ?Member
    {
        $idea = $comment->idea;

        return $idea === null ? null : $user->memberIn($idea->trip_id);
    }
}
