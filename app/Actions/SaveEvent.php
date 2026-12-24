<?php

namespace App\Actions;

use App\Enums\ActivityType;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveEvent
{
    /**
     * Creates the event, or updates $event when given. The caller validates and authorizes.
     *
     * @param  array{type: EventType, title: string, date: string, time: ?string, notes: ?string, idea_id: ?int}  $data
     */
    public function handle(Trip $trip, Member $actor, array $data, ?Event $event = null): Event
    {
        $event ??= $trip->events()->make();

        // Keep the stored moment unless the date, time or type changed: re-reading the
        // shown time in the date's timezone can move an event near the trip's edges.
        $sameMoment = $event->exists
            && $event->type === $data['type']
            && $event->date->toDateString() === $data['date']
            && $event->starts_at?->setTimezone($trip->eventTimezone($event->date, $event->type))->format('H:i') === $data['time'];

        $event->fill(Arr::except($data, 'time'));

        if (! $sameMoment) {
            $event->starts_at = $data['time'] === null ? null : $trip->startsAtFor($data['date'], $data['time'], $data['type']);
        }

        if ($data['type'] !== EventType::Personal) {
            $event->owner()->dissociate();
        } elseif ($event->owner_member_id === null) {
            $event->owner()->associate($actor);
        }

        if ($event->exists) {
            $event->save();

            return $event;
        }

        DB::transaction(function () use ($trip, $actor, $event): void {
            $event->creator()->associate($actor);
            $event->save();

            if ($event->type !== EventType::Deadline) {
                return;
            }

            $activity = $trip->activities()->make([
                'member_id' => $actor->id,
                'type' => ActivityType::DeadlineAdded,
                'meta' => ['title' => $event->title],
            ]);
            $activity->subject()->associate($event);
            $activity->save();
        });

        return $event;
    }
}
