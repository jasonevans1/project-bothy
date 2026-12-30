<?php

namespace App\Livewire;

use App\Actions\ChangeIdeaStatus;
use App\Actions\DeleteIdea;
use App\Enums\IdeaStatus;
use App\Enums\SuggestedMode;
use App\Enums\VoteScore;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Trip;
use App\Support\IdeaScore;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class IdeaDetail extends Component
{
    #[Locked]
    public Trip $trip;

    #[Locked]
    public Idea $idea;

    public string $status = '';

    public function mount(): void
    {
        $this->authorize('view', $this->idea);

        $this->status = $this->idea->status->value;
    }

    public function changeStatus(ChangeIdeaStatus $changeIdeaStatus): void
    {
        $this->authorize('changeStatus', $this->idea);
        $this->validate(['status' => ['required', Rule::enum(IdeaStatus::class)]]);

        $changeIdeaStatus->handle(
            $this->idea,
            auth()->user()?->memberIn($this->trip->id) ?? abort(403),
            IdeaStatus::from($this->status),
        );
    }

    /** Only needs to re-render: the numbers are queried in render(). */
    #[On('vote-cast')]
    public function refreshVotes(): void
    {
        $this->authorize('view', $this->idea);
    }

    public function delete(DeleteIdea $deleteIdea): void
    {
        $this->authorize('delete', $this->idea);

        $deleteIdea->handle($this->idea);

        $this->redirectRoute('trips.ideas', $this->trip);
    }

    public function render(): View
    {
        // Queried on every render: Livewire rehydrates the idea without aggregates.
        $votes = $this->idea->votes()->fromCurrentMembers()->with('member.user')->orderByDesc('score')->orderBy('id')->get();

        $score = new IdeaScore($votes->pluck('score', 'member_id')->all(), $this->trip->members()->count());
        $myId = auth()->user()?->memberIn($this->trip->id)?->id;

        return view('livewire.idea-detail', [
            'myVote' => $votes->firstWhere('member_id', $myId),
            'statuses' => IdeaStatus::cases(),
            'votes' => $votes,
            'todos' => $this->trip->todos()->where('idea_id', $this->idea->id)->with('assignee.user')
                ->orderByRaw('done_at is not null')->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')->get(),
            'score' => $score,
            'split' => $score->mode() === SuggestedMode::Split && $this->idea->status !== IdeaStatus::Passed,
            'summary' => $this->summary($votes, $score->interested()),
        ]);
    }

    /**
     * Who wants what, such as "Alex and Owen are interested. Priya would skip it."
     *
     * @param  Collection<int, IdeaVote>  $votes
     * @param  list<int>  $interested  member ids
     */
    private function summary(Collection $votes, array $interested): string
    {
        $sentences = [
            ':names is interested.|:names are interested.' => $votes->whereIn('member_id', $interested),
            ':names is happy to go along.|:names are happy to go along.' => $votes->where('score', VoteScore::HappyToGoAlong->value),
            ':names would skip it.|:names would skip it.' => $votes->where('score', VoteScore::Skip->value),
        ];

        return collect($sentences)
            ->filter(fn (Collection $group): bool => $group->isNotEmpty())
            ->map(fn (Collection $group, string $sentence): string => trans_choice($sentence, $group->count(), [
                'names' => $group->sortBy('member_id')->map(fn (IdeaVote $vote): ?string => $vote->member?->user->name)->join(', ', ' '.__('and').' '),
            ]))
            ->implode(' ') ?: __('No votes yet.');
    }
}
