<?php

namespace App\Actions;

use App\Models\LoginToken;
use App\Models\User;

class ConsumeLoginLink
{
    /** Uses the link and returns its user, or null if it is unknown, used, expired, or the user has no trip. */
    public function handle(string $token): ?User
    {
        $hash = hash('sha256', $token);

        // One conditional update, so two requests can't both win.
        $used = LoginToken::where('token_hash', $hash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->update(['used_at' => now()]);

        if ($used !== 1) {
            return null;
        }

        $user = LoginToken::where('token_hash', $hash)->firstOrFail()->user;

        return $user->trips()->exists() ? $user : null;
    }
}
