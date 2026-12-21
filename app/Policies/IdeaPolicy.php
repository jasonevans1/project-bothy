<?php

namespace App\Policies;

use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Trip;
use App\Models\User;

class IdeaPolicy
{
    public function view(User $user, Idea $idea): bool
    {
        return $user->memberIn($idea->trip_id) !== null;
    }

    public function create(User $user, Trip $trip): bool
    {
        return $user->memberIn($trip->id) !== null;
    }

    public function update(User $user, Idea $idea): bool
    {
        $member = $user->memberIn($idea->trip_id);

        return $member !== null && ($member->isOrganizer() || $member->id === $idea->created_by);
    }

    public function delete(User $user, Idea $idea): bool
    {
        return $this->update($user, $idea);
    }

    public function changeStatus(User $user, Idea $idea): bool
    {
        return $user->organizes($idea->trip_id);
    }

    public function comment(User $user, Idea $idea): bool
    {
        return $this->view($user, $idea);
    }

    public function vote(User $user, Idea $idea): bool
    {
        return $idea->status !== IdeaStatus::Passed && $this->view($user, $idea);
    }
}
