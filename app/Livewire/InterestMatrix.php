<?php

namespace App\Livewire;

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Enums\SuggestedMode;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use App\Support\IdeaScore;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class InterestMatrix extends Component
{
    #[Locked]
    public Trip $trip;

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

    public function render(): View
    {
        $this->authorize('view', $this->trip);

        $members = $this->trip->members()->with('user')->orderBy('id')->get();
        $regions = $this->trip->ideas()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region');
        $this->discardUnknownValues($regions->all());

        $ideas = $this->trip->ideas()
            ->when($this->category !== '', fn (Builder $query) => $query->where('category', $this->category))
            ->when($this->region !== '', fn (Builder $query) => $query->where('region', $this->region))
            ->when($this->status === 'active', fn (Builder $query) => $query->where('status', '!=', IdeaStatus::Passed))
            ->when(! in_array($this->status, ['active', 'all'], true), fn (Builder $query) => $query->where('status', $this->status))
            ->with(['votes' => fn ($votes) => $votes->fromCurrentMembers()])
            ->withGroupScore()
            // No votes sums to null, which must tie with a score of 0.
            ->when($this->sort === 'score', fn (Builder $query) => $query->orderByRaw('COALESCE(group_score, 0) desc'))
            ->when($this->sort === 'title', fn (Builder $query) => $query->orderBy('title'))
            ->latest()
            ->latest('id')
            ->get();

        $scores = $ideas->mapWithKeys(fn (Idea $idea): array => [
            $idea->id => new IdeaScore($idea->votes->pluck('score', 'member_id')->all(), $members->count()),
        ]);

        return view('livewire.interest-matrix', [
            'regions' => $regions,
            'categories' => IdeaCategory::cases(),
            'statuses' => IdeaStatus::cases(),
            'members' => $members,
            'ideas' => $ideas,
            'scores' => $scores,
            'splitGroups' => $this->splitGroups($ideas, $members, $scores),
        ]);
    }

    /**
     * Split ideas grouped by who is interested, biggest group first. Passed ideas never appear.
     *
     * @param  Collection<int, Idea>  $ideas
     * @param  Collection<int, Member>  $members  in column order
     * @param  SupportCollection<int, IdeaScore>  $scores  keyed by idea id
     * @return SupportCollection<int, array{label: string, ideas: Collection<int, Idea>}>
     */
    private function splitGroups(Collection $ideas, Collection $members, SupportCollection $scores): SupportCollection
    {
        return $ideas
            ->filter(fn (Idea $idea): bool => $idea->status !== IdeaStatus::Passed && $scores[$idea->id]->mode() === SuggestedMode::Split)
            // Keyed by member ids, so two groups of same-named people stay apart.
            ->groupBy(fn (Idea $idea): string => collect($scores[$idea->id]->interested())->sort()->implode(','))
            ->map(fn (Collection $group): array => [
                'label' => $members->whereIn('id', $scores[$group->firstOrFail()->id]->interested())
                    ->map(fn (Member $member): string => $member->user->name)
                    ->implode(' + '),
                'ideas' => $group,
            ])
            ->sort(fn (array $a, array $b): int => [$b['ideas']->count(), $a['label']] <=> [$a['ideas']->count(), $b['label']])
            ->values();
    }

    /**
     * The properties come from the query string, so anything can arrive in them.
     *
     * @param  array<int, mixed>  $regions
     */
    private function discardUnknownValues(array $regions): void
    {
        if (IdeaCategory::tryFrom($this->category) === null) {
            $this->reset('category');
        }

        if (! in_array($this->region, $regions, true)) {
            $this->reset('region');
        }

        if ($this->status !== 'all' && IdeaStatus::tryFrom($this->status) === null) {
            $this->reset('status');
        }

        if (! in_array($this->sort, ['score', 'title'], true)) {
            $this->reset('sort');
        }
    }
}
