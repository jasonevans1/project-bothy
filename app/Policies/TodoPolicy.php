<?php

namespace App\Policies;

use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;

class TodoPolicy
{
    public function view(User $user, Todo $todo): bool
    {
        return $user->memberIn($todo->trip_id) !== null;
    }

    public function create(User $user, Trip $trip): bool
    {
        return $user->memberIn($trip->id) !== null;
    }

    /** Mark done or not done. */
    public function toggle(User $user, Todo $todo): bool
    {
        return $this->view($user, $todo);
    }

    /** Take on a to-do nobody has. */
    public function claim(User $user, Todo $todo): bool
    {
        return $this->view($user, $todo);
    }

    public function update(User $user, Todo $todo): bool
    {
        $member = $user->memberIn($todo->trip_id);

        return $member !== null
            && ($member->isOrganizer() || in_array($member->id, [$todo->created_by, $todo->assignee_id], true));
    }

    public function delete(User $user, Todo $todo): bool
    {
        return $this->update($user, $todo);
    }
}
