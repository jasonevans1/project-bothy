<?php

namespace App\Livewire;

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class IdeasBoard extends Component
{
    #[Locked]
    public Trip $trip;

    #[Url]
    public string $filter = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $region = '';

    #[Url]
    public string $status = 'active';

    #[Url]
    public string $sort = 'score';

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    /** A card's vote buttons changed a vote: re-render for the new score. */
    #[On('vote-cast')]
    public function refreshVotes(): void
    {
        $this->authorize('view', $this->trip);
    }

    public function render(): View
    {
        $member = auth()->user()->memberIn($this->trip->id) ?? abort(403);
        $regions = $this->trip->ideas()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region');
        $this->discardUnknownValues($regions->all());

        return view('livewire.ideas-board', [
            'regions' => $regions,
            'categories' => IdeaCategory::cases(),
            'statuses' => IdeaStatus::cases(),
            'ideas' => $this->trip->ideas()
                ->when($this->filter === 'not-voted', fn (Builder $query) => $query->notVotedBy($member))
                ->when($this->category !== '', fn (Builder $query) => $query->where('category', $this->category))
                ->when($this->region !== '', fn (Builder $query) => $query->where('region', $this->region))
                ->when($this->status === 'active', fn (Builder $query) => $query->where('status', '!=', IdeaStatus::Passed))
                ->when(! in_array($this->status, ['active', 'all'], true), fn (Builder $query) => $query->where('status', $this->status))
                ->withGroupScore()
                ->with(['votes' => fn ($votes) => $votes->where('member_id', $member->id)])
                // No votes sums to null, which must tie with a score of 0.
                ->when($this->sort === 'score', fn (Builder $query) => $query->orderByRaw('COALESCE(group_score, 0) desc'))
                ->when($this->sort === 'title', fn (Builder $query) => $query->orderBy('title'))
                ->latest()
                ->latest('id')
                ->get(),
        ]);
    }

    /**
     * The properties come from the query string, so anything can arrive in them.
     *
     * @param  array<int, mixed>  $regions
     */
    private function discardUnknownValues(array $regions): void
    {
        if ($this->filter !== 'not-voted') {
            $this->reset('filter');
        }

        if (IdeaCategory::tryFrom($this->category) === null) {
            $this->reset('category');
        }

        if (! in_array($this->region, $regions, true)) {
            $this->reset('region');
        }

        if ($this->status !== 'all' && IdeaStatus::tryFrom($this->status) === null) {
            $this->reset('status');
        }

        if (! in_array($this->sort, ['score', 'newest', 'title'], true)) {
            $this->reset('sort');
        }
    }
}
