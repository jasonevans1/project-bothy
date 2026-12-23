<?php

namespace App\Livewire;

use App\Actions\ChangeIdeaStatus;
use App\Actions\DeleteIdea;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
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

        return view('livewire.idea-detail', [
            'statuses' => IdeaStatus::cases(),
            'votes' => $votes,
            'groupScore' => $votes->sum('score'),
            'voteLabels' => ['Skip', 'Happy to go along', 'Keen', 'Must do'],
        ]);
    }
}
