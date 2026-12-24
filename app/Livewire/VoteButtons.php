<?php

namespace App\Livewire;

use App\Actions\CastVote;
use App\Actions\SaveVoteNote;
use App\Enums\VoteScore;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VoteButtons extends Component
{
    #[Locked]
    public Trip $trip;

    #[Locked]
    public Idea $idea;

    #[Locked]
    public bool $withNote = false;

    /** Emoji only below `sm`, for the board cards. */
    #[Locked]
    public bool $compact = false;

    public ?int $score = null;

    public string $note = '';

    public function vote(int $score, CastVote $castVote): void
    {
        [$idea, $member] = $this->authorizeVote();

        $this->score = $castVote->handle($idea, $member, VoteScore::tryFrom($score) ?? abort(422))?->score;

        if ($this->score === null) {
            $this->note = '';
        }

        $this->dispatch('vote-cast', ideaId: $idea->id);
    }

    public function saveNote(SaveVoteNote $saveVoteNote): void
    {
        [$idea, $member] = $this->authorizeVote();
        $this->validate(['note' => ['nullable', 'string', 'max:140']]);

        $saveVoteNote->handle($idea, $member, $this->note);

        $this->dispatch('vote-cast', ideaId: $idea->id);
    }

    /**
     * The policy sees the freshly rehydrated idea; the re-fetch refuses deleted or other-trip ideas.
     *
     * @return array{Idea, Member}
     */
    private function authorizeVote(): array
    {
        $this->authorize('vote', $this->idea);

        return [
            $this->trip->ideas()->findOrFail($this->idea->id),
            auth()->user()?->memberIn($this->trip->id) ?? abort(403),
        ];
    }

    public function render(): View
    {
        return view('livewire.vote-buttons');
    }
}
