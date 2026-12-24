<?php

namespace App\Actions;

use App\Models\Idea;
use App\Models\Member;

class SaveVoteNote
{
    /** The caller validates the length. */
    public function handle(Idea $idea, Member $member, ?string $note): void
    {
        $note = trim($note ?? '');

        $idea->votes()->where('member_id', $member->id)->update(['note' => $note === '' ? null : $note]);
    }
}
