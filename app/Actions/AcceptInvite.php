<?php

namespace App\Actions;

use App\Enums\ActivityType;
use App\Enums\MemberColor;
use App\Enums\MemberRole;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AcceptInvite
{
    public function handle(string $token): ?User
    {
        return DB::transaction(function () use ($token): ?User {
            $invite = Invite::where('token_hash', hash('sha256', $token))
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $invite) {
                return null;
            }

            $user = User::firstOrCreate(['email' => $invite->email], ['name' => $invite->name]);

            $member = $invite->trip->members()->withTrashed()->firstOrNew(['user_id' => $user->id]);
            $member->trip_id = $invite->trip_id;
            $member->user_id = $user->id;
            $member->role = MemberRole::Member;
            $member->color ??= $this->unusedColor($invite);
            $member->deleted_at = null;
            $member->save();

            $invite->trip->activities()->create(['member_id' => $member->id, 'type' => ActivityType::MemberJoined]);
            $invite->accepted_at = now();
            $invite->save();

            Auth::login($user, remember: true);

            return $user;
        });
    }

    private function unusedColor(Invite $invite): MemberColor
    {
        $used = $invite->trip->members()->pluck('color');

        return collect(MemberColor::cases())->first(fn ($c) => ! $used->contains($c)) ?? MemberColor::cases()[0];
    }
}
