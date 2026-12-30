<?php

namespace App\Actions;

use App\Enums\EventType;
use App\Models\Member;
use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SaveTripSettings
{
    /**
     * The caller validates and authorizes. $actor is recorded as the creator of new system events.
     *
     * @param  array{name: string, description: ?string, starts_on: ?string, ends_on: ?string, dates_tbd_label: ?string, timezone: string, planning_timezone: string}  $data
     */
    public function handle(Trip $trip, Member $actor, array $data): void
    {
        DB::transaction(function () use ($trip, $actor, $data): void {
            $trip->update($data);

            $end = $trip->ends_on?->toDateString();
            $start = $trip->starts_on?->toDateString();

            $this->syncEvent($trip, $actor, 'trip_start', 'Trip starts', $start);
            $this->syncEvent($trip, $actor, 'trip_end', 'Trip ends', $end === $start ? null : $end);
            $this->recalculateDates($trip);
        });
    }

    // A timed event keeps its moment; only the local day it falls on can change.
    private function recalculateDates(Trip $trip): void
    {
        foreach ($trip->events()->whereNotNull('starts_at')->get() as $event) {
            if ($event->starts_at !== null) {
                $event->date = CarbonImmutable::parse($trip->localDateFor($event->starts_at, $event->type));
                $event->save();
            }
        }
    }

    private function syncEvent(Trip $trip, Member $actor, string $key, string $title, ?string $date): void
    {
        $event = $trip->events()->where('system_key', $key)->first();

        if ($date === null) {
            $event?->delete();

            return;
        }

        if ($event === null) {
            $event = $trip->events()->make();
            $event->system_key = $key;
            $event->created_by = $actor->id;
        }

        $event->fill(['type' => EventType::Trip, 'title' => $title, 'date' => $date, 'starts_at' => null])->save();
    }
}
