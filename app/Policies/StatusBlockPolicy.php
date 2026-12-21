<?php

namespace App\Policies;

use App\Models\StatusBlock;
use App\Models\Trip;
use App\Models\User;

class StatusBlockPolicy
{
    public function create(User $user, Trip $trip): bool
    {
        return $user->organizes($trip->id);
    }

    public function update(User $user, StatusBlock $block): bool
    {
        return $user->organizes($block->trip_id);
    }

    public function delete(User $user, StatusBlock $block): bool
    {
        return $this->update($user, $block);
    }
}
