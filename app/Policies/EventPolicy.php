<?php

namespace App\Policies;

use App\Enums\EventType;
use App\Models\Event;
use App\Models\Trip;
use App\Models\User;

class EventPolicy
{
    public function view(User $user, Event $event): bool
    {
        return $user->memberIn($event->trip_id) !== null;
    }

    /** Also check this for the new type when an event's type changes. */
    public function create(User $user, Trip $trip, EventType $type): bool
    {
        $member = $user->memberIn($trip->id);

        return $member !== null && ($member->isOrganizer() || $type === EventType::Personal);
    }

    public function update(User $user, Event $event): bool
    {
        $member = $user->memberIn($event->trip_id);

        return $member !== null && ($member->isOrganizer()
            || ($event->type === EventType::Personal && $member->id === $event->owner_member_id));
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
