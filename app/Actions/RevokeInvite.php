<?php

namespace App\Actions;

use App\Models\Invite;

class RevokeInvite
{
    public function handle(Invite $invite): void
    {
        Invite::whereKey($invite->id)->whereNull('accepted_at')->delete();
    }
}
