<?php

namespace App\Livewire;

use App\Enums\EventType;
use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DatesCalendar extends Component
{
    #[Locked]
    public Trip $trip;

    /** Where it is: 'home', 'dates' or 'form'. Decides what goes around the month. */
    #[Locked]
    public string $page = 'home';

    /** First day of the month on show. */
    #[Locked]
    public string $month = '';

    public function mount(): void
    {
        $this->authorize('view', $this->trip);

        $today = $this->trip->today()->toDateString();
        $start = $this->trip->starts_on?->toDateString() ?? $today;
        // The home follows a trip that is under way; the Dates pages always open on its first month.
        $this->month = CarbonImmutable::parse($this->page === 'home' ? max($start, $today) : $start)->startOfMonth()->toDateString();
    }

    public function previousMonth(): void
    {
        $this->show(-1);
    }

    public function nextMonth(): void
    {
        $this->show(1);
    }

    public function render(): View
    {
        $month = CarbonImmutable::parse($this->month);

        return view('livewire.dates-calendar', [
            'firstDay' => $month,
            // The trip's own start and end are the shaded days, so they aren't listed again.
            'events' => $this->trip->events()
                ->whereNull('system_key')
                ->whereDate('date', '>=', $month)
                ->whereDate('date', '<=', $month->endOfMonth())
                ->orderBy('date')
                ->orderBy('id')
                ->get(),
            'nextDeadline' => $this->page !== 'home' ? null : $this->trip->events()
                ->where('type', EventType::Deadline)
                ->whereDate('date', '>=', $this->trip->today())
                ->orderBy('date')
                ->orderBy('id')
                ->first(),
        ]);
    }

    private function show(int $months): void
    {
        $this->authorize('view', $this->trip);
        $this->month = CarbonImmutable::parse($this->month)->addMonths($months)->toDateString();
    }
}
