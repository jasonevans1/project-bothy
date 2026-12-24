<?php

namespace App\Actions;

use App\Enums\VoteScore;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;

class CastVote
{
    public function handle(Idea $idea, Member $member, VoteScore $score): ?IdeaVote
    {
        $current = $idea->votes()->where('member_id', $member->id)->first();

        if ($current?->score === $score->value) {
            $current->delete();

            return null;
        }

        return $idea->votes()->updateOrCreate(['member_id' => $member->id], ['score' => $score->value]);
    }
}
