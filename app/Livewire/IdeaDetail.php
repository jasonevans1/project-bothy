<?php

namespace App\Livewire;

use App\Actions\ChangeIdeaStatus;
use App\Actions\DeleteIdea;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Trip;
use App\Support\IdeaScore;
use Illuminate\Contracts\View\View;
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
            'interestedNames' => $votes->whereIn('member_id', $score->interested())->sortBy('member_id')
                ->map(fn (IdeaVote $vote): ?string => $vote->member?->user->name)->implode(', '),
        ]);
    }
}
