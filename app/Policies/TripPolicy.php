<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;

class TripPolicy
{
    public function view(User $user, Trip $trip): bool
    {
        return $user->memberIn($trip->id) !== null;
    }

    /** Settings and invites. */
    public function update(User $user, Trip $trip): bool
    {
        return $user->organizes($trip->id);
    }
}
