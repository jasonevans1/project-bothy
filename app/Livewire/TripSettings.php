<?php

namespace App\Livewire;

use App\Actions\SaveTripSettings;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TripSettings extends Component
{
    #[Locked]
    public Trip $trip;

    public string $name = '';

    public string $description = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public string $dates_tbd_label = '';

    public string $timezone = '';

    public string $planning_timezone = '';

    public bool $saved = false;

    public function mount(): void
    {
        $this->authorize('update', $this->trip);

        $this->name = $this->trip->name;
        $this->description = (string) $this->trip->description;
        $this->starts_on = $this->trip->starts_on?->toDateString() ?? '';
        $this->ends_on = $this->trip->ends_on?->toDateString() ?? '';
        $this->dates_tbd_label = (string) $this->trip->dates_tbd_label;
        $this->timezone = $this->trip->timezone;
        $this->planning_timezone = $this->trip->planning_timezone;
    }

    public function save(SaveTripSettings $saveTripSettings): void
    {
        $this->authorize('update', $this->trip);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'starts_on' => ['nullable', 'required_with:ends_on', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'dates_tbd_label' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'timezone:all'],
            'planning_timezone' => ['required', 'timezone:all'],
        ]);

        $saveTripSettings->handle($this->trip, $this->member(), [
            'name' => $this->name,
            'description' => trim($this->description) ?: null,
            'starts_on' => $this->starts_on ?: null,
            'ends_on' => $this->ends_on ?: null,
            'dates_tbd_label' => $this->dates_tbd_label ?: null,
            'timezone' => $this->timezone,
            'planning_timezone' => $this->planning_timezone,
        ]);

        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.trip-settings', ['timezones' => DateTimeZone::listIdentifiers()]);
    }

    private function member(): Member
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->memberIn($this->trip->id) ?? abort(403);
    }
}
