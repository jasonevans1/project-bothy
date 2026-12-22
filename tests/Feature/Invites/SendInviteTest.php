<?php

use App\Actions\RevokeInvite;
use App\Actions\SendInvite;
use App\Models\Invite;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripInvite;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Notification::fake();
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
});

function sendInvite(Trip $trip, Member $by, string $email = 'new@example.com'): Invite
{
    return app(SendInvite::class)->handle($trip, $by, 'Newbie', $email);
}

function sentUrl(): string
{
    $url = null;
    Notification::assertSentOnDemand(TripInvite::class, function (TripInvite $n) use (&$url) {
        $url = $n->url;

        return true;
    });

    return $url;
}

it('saves a pending invite and emails a link that expires in 7 days', function () {
    $invite = sendInvite($this->trip, $this->organizer, ' New@Example.com ');

    expect($invite->email)->toBe('new@example.com')
        ->and($invite->accepted_at)->toBeNull()
        ->and($invite->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();

    Notification::assertSentOnDemand(TripInvite::class, function (TripInvite $n, array $channels, $notifiable) {
        return $notifiable->routes['mail'] === 'new@example.com'
            && $n->tripName === $this->trip->name
            && $n->inviterName === $this->organizer->user->name
            && str_starts_with($n->url, rtrim(config('app.url'), '/').'/invites/')
            && $n->toMail($notifiable)->outroLines === ['This link lasts 7 days.'];
    });
});

it('replaces the token and expiry when the same email is invited again', function () {
    $first = sendInvite($this->trip, $this->organizer);
    $hash = $first->token_hash;
    $this->travel(2)->days();

    $second = sendInvite($this->trip, $this->organizer);

    expect(Invite::count())->toBe(1)
        ->and($second->token_hash)->not->toBe($hash)
        ->and($second->expires_at->gt($first->expires_at))->toBeTrue();
});

it('refuses an email that is already an active member of the trip', function () {
    $member = Member::factory()->for($this->trip)->create();

    sendInvite($this->trip, $this->organizer, strtoupper($member->user->email));
})->throws(ValidationException::class, "They're already on this trip.");

it('allows inviting a removed member again', function () {
    $member = Member::factory()->for($this->trip)->create();
    $member->delete();

    sendInvite($this->trip, $this->organizer, $member->user->email);

    expect(Invite::count())->toBe(1);
});

it('allows inviting someone who belongs to another trip', function () {
    $user = User::factory()->create();
    Member::factory()->for(Trip::factory()->create())->for($user)->create();

    sendInvite($this->trip, $this->organizer, $user->email);

    expect($this->trip->invites()->count())->toBe(1);
});

it('revokes a pending invite but leaves an accepted one alone', function () {
    $pending = Invite::factory()->for($this->trip)->create(['invited_by' => $this->organizer->id]);
    $accepted = Invite::factory()->for($this->trip)->create(['invited_by' => $this->organizer->id]);
    $accepted->accepted_at = now();
    $accepted->save();

    app(RevokeInvite::class)->handle($pending);
    app(RevokeInvite::class)->handle($accepted);

    expect(Invite::pluck('id')->all())->toBe([$accepted->id]);
});

it('stores only a hash of the token', function () {
    $invite = sendInvite($this->trip, $this->organizer);

    $token = basename(parse_url(sentUrl(), PHP_URL_PATH));

    expect($token)->toHaveLength(64)
        ->and($invite->token_hash)->toBe(hash('sha256', $token))
        ->and(Invite::where('token_hash', $token)->exists())->toBeFalse();
});
