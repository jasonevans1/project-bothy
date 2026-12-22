<?php

namespace App\Actions;

use App\Models\LoginToken;
use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class SendLoginLink
{
    public function handle(string $email): void
    {
        $user = User::where('email', Str::lower(trim($email)))->first();

        if (! $user?->trips()->exists()) {
            return;
        }

        $token = Str::random(64);
        $expiresAt = now()->addMinutes(15);

        $loginToken = new LoginToken([
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);
        $loginToken->user()->associate($user)->save();

        $url = rtrim(config('app.url'), '/').URL::temporarySignedRoute('login.link', $expiresAt, ['token' => $token], absolute: false);

        $user->notify(new LoginLink($url));
    }
}
