<?php

namespace App\Support;

use App\Enums\SuggestedMode;
use App\Enums\VoteScore;
use App\Models\Idea;

final class IdeaScore
{
    /** @param array<int, int> $scores member id => score, current members only */
    public function __construct(private array $scores, private int $members) {}

    public static function forIdea(Idea $idea, int $members): self
    {
        return new self($idea->votes()->fromCurrentMembers()->pluck('score', 'member_id')->all(), $members);
    }

    public function votesIn(): int
    {
        return count($this->scores);
    }

    public function members(): int
    {
        return $this->members;
    }

    public function groupScore(): int
    {
        return array_sum($this->scores);
    }

    /** The group score if every member voted Must do. */
    public function maxScore(): int
    {
        return $this->members * VoteScore::MustDo->value;
    }

    public function hasConsensus(): bool
    {
        return $this->allVotesIn() && ! in_array(0, $this->scores, true);
    }

    public function mode(): SuggestedMode
    {
        if (! $this->allVotesIn()) {
            return SuggestedMode::Undecided;
        }

        $keen = count($this->interested());

        if ($keen >= max(2, $this->members - 1)) {
            return SuggestedMode::Together;
        }

        // Anything keen enough for "together" has returned, so keen <= members - 2 here.
        return $keen >= 2 && in_array(0, $this->scores, true) ? SuggestedMode::Split : SuggestedMode::Undecided;
    }

    /** @return list<int> member ids scoring 2 or more, in the order given */
    public function interested(): array
    {
        return array_keys(array_filter($this->scores, fn (int $score): bool => $score >= 2));
    }

    private function allVotesIn(): bool
    {
        return $this->members > 0 && $this->votesIn() === $this->members;
    }
}
