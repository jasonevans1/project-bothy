<?php

namespace App\Actions;

use App\Models\Invite;
use App\Models\Member;
use App\Models\Trip;
use App\Notifications\TripInvite;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendInvite
{
    public function handle(Trip $trip, Member $inviter, string $name, string $email): Invite
    {
        $email = Str::lower(trim($email));

        if ($trip->members()->whereHas('user', fn ($q) => $q->where('email', $email))->exists()) {
            throw ValidationException::withMessages(['email' => "They're already on this trip."]);
        }

        $token = Str::random(64);
        $expiresAt = now()->addDays(7);

        $invite = $trip->invites()->firstOrNew(['email' => $email]);
        $invite->fill([
            'name' => $name,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
            'invited_by' => $inviter->id,
        ]);
        $invite->accepted_at = null;
        $invite->save();

        $url = rtrim(config('app.url'), '/').URL::temporarySignedRoute('invites.show', $expiresAt, ['token' => $token], absolute: false);

        Notification::route('mail', $email)->notify(new TripInvite($trip->name, $inviter->user->name, $url));

        return $invite;
    }
}
