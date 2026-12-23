<?php

namespace App\Support;

use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Todo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class NeedsAttention
{
    public function __construct(private readonly Member $member) {}

    public function unvotedIdeas(): int
    {
        return Idea::where('trip_id', $this->member->trip_id)
            ->where('status', '!=', IdeaStatus::Passed)
            ->whereDoesntHave('votes', fn ($votes) => $votes->where('member_id', $this->member->id))
            ->count();
    }

    /** @return Collection<int, Todo> */
    public function todos(): Collection
    {
        return Todo::where('trip_id', $this->member->trip_id)
            ->where('assignee_id', $this->member->id)
            ->whereNull('done_at')
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<=', $this->today()->addDays(14))
            ->orderBy('due_on')
            ->get();
    }

    /** @return Collection<int, Event> */
    public function events(): Collection
    {
        return Event::where('trip_id', $this->member->trip_id)
            ->whereIn('type', [EventType::Deadline, EventType::Window])
            ->whereDate('date', '>=', $this->today())
            ->whereDate('date', '<=', $this->today()->addDays(30))
            ->orderBy('date')
            ->get();
    }

    private function today(): CarbonImmutable
    {
        return $this->member->trip->today();
    }
}
