<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DatesList extends Component
{
    #[Locked]
    public Trip $trip;

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    public function render(): View
    {
        $today = $this->trip->today()->toDateString();

        [$upcoming, $past] = $this->trip->events()
            ->with(['owner.user', 'idea', 'trip'])
            ->orderBy('date')
            ->orderByRaw('starts_at is not null')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get()
            ->partition(fn (Event $event): bool => $event->date->toDateString() >= $today);

        $month = fn (Event $event): string => $event->date->format('F Y');

        return view('livewire.dates-list', [
            'upcoming' => $upcoming->groupBy($month),
            'past' => $past->reverse()->groupBy($month),
            'pastCount' => $past->count(),
        ]);
    }
}
