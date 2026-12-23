<?php

namespace App\Livewire;

use App\Models\Trip;
use App\Support\NeedsAttention;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TripHome extends Component
{
    #[Locked]
    public Trip $trip;

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    public function render(): View
    {
        $attention = new NeedsAttention(auth()->user()->memberIn($this->trip->id) ?? abort(403));

        return view('livewire.trip-home', [
            'unvoted' => $attention->unvotedIdeas(),
            'todos' => $attention->todos(),
            'events' => $attention->events(),
            'today' => $this->trip->today(),
            'activities' => $this->trip->activities()->with('member.user')->latest('created_at')->latest('id')->limit(20)->get(),
            'members' => $this->trip->members()->with('user')->get()->sortBy('user.name', SORT_NATURAL | SORT_FLAG_CASE),
        ]);
    }
}
