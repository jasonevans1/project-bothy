<?php

namespace App\Support;

use App\Enums\BlockStatus;
use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class NeedsAttention
{
    public function __construct(private readonly Member $member) {}

    public function unvotedIdeas(): int
    {
        return Idea::where('trip_id', $this->member->trip_id)
            ->where('status', '!=', IdeaStatus::Passed)
            ->notVotedBy($this->member)
            ->count();
    }

    /**
     * Planning items whose linked to-dos are all done, for organizers to mark done.
     *
     * @return Collection<int, StatusBlock>
     */
    public function settledBlocks(): Collection
    {
        if (! $this->member->isOrganizer()) {
            return new Collection;
        }

        return StatusBlock::where('trip_id', $this->member->trip_id)
            ->where('status', '!=', BlockStatus::Done)
            ->whereHas('todos')
            ->whereDoesntHave('todos', fn (Builder $query) => $query->whereNull('done_at'))
            ->with(['todos' => fn ($todos) => $todos->with('completer.user')->latest('done_at')])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * Open to-dos that are the member's or nobody's, unless they're due more than 14 days out.
     *
     * @return Collection<int, Todo>
     */
    public function todos(): Collection
    {
        return Todo::where('trip_id', $this->member->trip_id)
            ->where(fn (Builder $query) => $query->where('assignee_id', $this->member->id)->orWhereNull('assignee_id'))
            ->whereNull('done_at')
            ->where(fn (Builder $query) => $query->whereNull('due_on')->orWhereDate('due_on', '<=', $this->today()->addDays(14)))
            ->orderByRaw('assignee_id is null')
            ->orderByRaw('due_on is null')
            ->orderBy('due_on')
            ->orderBy('id')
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
