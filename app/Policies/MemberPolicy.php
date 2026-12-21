<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function update(User $user, Member $member): bool
    {
        return $user->memberIn($member->trip_id)?->is($member) ?? false;
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->organizes($member->trip_id) && $member->user_id !== $user->id;
    }
}
