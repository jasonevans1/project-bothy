<?php

namespace App\Livewire;

use App\Actions\DeleteEvent;
use App\Actions\SaveEvent;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EventForm extends Component
{
    #[Locked]
    public Trip $trip;

    #[Locked]
    public ?Event $event = null;

    public string $type = '';

    public string $title = '';

    public string $date = '';

    public string $time = '';

    public string $notes = '';

    public string $ideaId = '';

    public function mount(): void
    {
        if ($event = $this->event) {
            $this->authorize('update', $event);
            $this->refuseSystemEvent();

            $this->type = $event->type->value;
            $this->title = $event->title;
            $this->date = $event->date->toDateString();
            $this->time = $event->starts_at?->setTimezone($this->trip->eventTimezone($event->date, $event->type))->format('H:i') ?? '';
            $this->notes = $event->notes ?? '';
            $this->ideaId = (string) $this->trip->ideas()->find($event->idea_id)?->id;
        } else {
            $this->authorize('view', $this->trip);
            $this->type = ($this->organizes() ? EventType::Deadline : EventType::Personal)->value;
        }
    }

    public function save(SaveEvent $saveEvent): void
    {
        $this->validate([
            'type' => ['required', Rule::enum(EventType::class)],
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'ideaId' => ['nullable', Rule::exists('ideas', 'id')->where('trip_id', $this->trip->id)->whereNull('deleted_at')],
        ]);

        $type = EventType::from($this->type);

        if ($this->event) {
            $this->authorize('update', $this->event);
            $this->refuseSystemEvent();
        }

        // A new event, or a new type for an old one, needs the right to create that type.
        if ($this->event?->type !== $type) {
            $this->authorize('create', [Event::class, $this->trip, $type]);
        }

        $by = auth()->user()?->memberIn($this->trip->id) ?? abort(403);

        $saveEvent->handle($this->trip, $by, [
            'type' => $type,
            'title' => $this->title,
            'date' => $this->date,
            'time' => $this->time === '' ? null : $this->time,
            'notes' => $this->notes === '' ? null : $this->notes,
            'idea_id' => $this->ideaId === '' ? null : (int) $this->ideaId,
        ], $this->event);

        $this->redirectRoute('trips.dates', $this->trip);
    }

    public function delete(DeleteEvent $deleteEvent): void
    {
        $event = $this->event ?? abort(404);
        $this->authorize('delete', $event);
        $this->refuseSystemEvent();

        $deleteEvent->handle($event);

        $this->redirectRoute('trips.dates', $this->trip);
    }

    public function render(): View
    {
        $type = EventType::tryFrom($this->type) ?? EventType::Personal;

        return view('livewire.event-form', [
            'types' => $this->organizes() ? EventType::cases() : [EventType::Personal],
            'ideas' => $this->trip->ideas()->orderBy('title')->get(),
            // A time typed here is read in this zone; it depends on the date and type.
            'timezone' => $this->trip->eventTimezone($this->date, $type),
            'typeHint' => $type->hint(),
        ]);
    }

    private function refuseSystemEvent(): void
    {
        abort_if($this->event?->system_key !== null, 403, __('Set in trip settings'));
    }

    private function organizes(): bool
    {
        return auth()->user()?->organizes($this->trip->id) ?? false;
    }
}
