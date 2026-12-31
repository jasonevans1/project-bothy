<?php

namespace App\Livewire;

use App\Actions\ClaimTodo;
use App\Actions\ToggleTodo;
use App\Enums\BlockStatus;
use App\Models\Member;
use App\Models\Trip;
use App\Support\NeedsAttention;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class TripHome extends Component
{
    #[Locked]
    public Trip $trip;

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    /** A planning item changed in the list below: re-render what needs attention. */
    #[On('planning-changed')]
    public function refreshPlanning(): void
    {
        $this->authorize('view', $this->trip);
    }

    public function completeTodo(int $id, ToggleTodo $toggleTodo): void
    {
        $todo = $this->trip->todos()->findOrFail($id);
        $this->authorize('toggle', $todo);

        $toggleTodo->handle($todo, $this->member(), true);
    }

    public function claimTodo(int $id, ClaimTodo $claimTodo): void
    {
        $todo = $this->trip->todos()->findOrFail($id);
        $this->authorize('claim', $todo);

        $claimTodo->handle($todo, $this->member());
    }

    public function completeBlock(int $id): void
    {
        $block = $this->trip->statusBlocks()->findOrFail($id);
        $this->authorize('update', $block);

        $block->update(['status' => BlockStatus::Done]);
        $this->dispatch('planning-changed')->to(StatusBlocks::class);
    }

    public function render(): View
    {
        $attention = new NeedsAttention($me = $this->member());

        return view('livewire.trip-home', [
            'me' => $me,
            'settledBlocks' => $attention->settledBlocks(),
            'unvoted' => $attention->unvotedIdeas(),
            'todos' => $attention->todos(),
            'events' => $attention->events(),
            'today' => $this->trip->today(),
            'activities' => $this->trip->activities()->with('member.user')->latest('created_at')->latest('id')->limit(20)->get(),
            'members' => $this->trip->members()->with('user')->get()->sortBy('user.name', SORT_NATURAL | SORT_FLAG_CASE),
        ]);
    }

    private function member(): Member
    {
        return auth()->user()?->memberIn($this->trip->id) ?? abort(403);
    }
}
