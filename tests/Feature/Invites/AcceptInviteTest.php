<?php

use App\Actions\RevokeInvite;
use App\Actions\SendInvite;
use App\Enums\ActivityType;
use App\Enums\MemberColor;
use App\Enums\MemberRole;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripInvite;
use Illuminate\Support\Facades\Notification;

const INVALID = "This invite link isn't valid, so ask the organizer to resend it";

beforeEach(function () {
    Notification::fake();
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
});

function invite(Trip $trip, Member $by, string $email = 'new@example.com'): string
{
    app(SendInvite::class)->handle($trip, $by, 'Newbie', $email);
    $url = null;
    Notification::assertSentOnDemand(TripInvite::class, function (TripInvite $n) use (&$url) {
        $url = $n->url;

        return true;
    });
    Notification::fake();

    return $url;
}

it('AC2: continuing from a valid invite creates the user, adds them as a member, logs them in and marks it accepted', function () {
    $url = invite($this->trip, $this->organizer);

    $response = $this->post($url);

    $user = User::where('email', 'new@example.com')->firstOrFail();
    $member = $this->trip->members()->where('user_id', $user->id)->firstOrFail();
    $response->assertRedirect(route('trips.show', $this->trip));
    expect($user->name)->toBe('Newbie')
        ->and($member->role)->toBe(MemberRole::Member)
        ->and($this->trip->invites()->first()->accepted_at)->not->toBeNull()
        ->and($this->trip->activities()->where('member_id', $member->id)->where('type', ActivityType::MemberJoined)->exists())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('AC3: an expired, used or tampered invite shows the friendly page and logs nobody in', function () {
    $url = invite($this->trip, $this->organizer);

    $this->get($url.'x')->assertForbidden()->assertSee(INVALID)->assertSee('Already joined? Log in');
    $this->post($url.'x')->assertForbidden();

    $this->post($url)->assertRedirect();
    auth()->logout();
    $this->get($url)->assertForbidden()->assertSee(INVALID);
    $this->post($url)->assertForbidden();
    $this->assertGuest();

    $expired = invite($this->trip, $this->organizer, 'late@example.com');
    $this->travel(8)->days();
    $this->get($expired)->assertForbidden();
    $this->post($expired)->assertForbidden();
    $this->assertGuest();
    expect(User::where('email', 'late@example.com')->exists())->toBeFalse();
});

it('AC5: resending an invite emails a new link and the old one stops working', function () {
    $old = invite($this->trip, $this->organizer);
    $new = invite($this->trip, $this->organizer);

    $this->post($old)->assertForbidden();
    $this->assertGuest();
    $this->post($new)->assertRedirect();
});

it('AC15: a revoked invite link stops working', function () {
    $url = invite($this->trip, $this->organizer);
    app(RevokeInvite::class)->handle($this->trip->invites()->first());

    $this->get($url)->assertForbidden();
    $this->post($url)->assertForbidden();
    $this->assertGuest();
});

it('does not accept the invite when the link is only opened', function () {
    $url = invite($this->trip, $this->organizer);

    $this->get($url)->assertOk()->assertSee('Continue');

    expect($this->trip->invites()->first()->accepted_at)->toBeNull()
        ->and(User::where('email', 'new@example.com')->exists())->toBeFalse();
    $this->assertGuest();
});

it('reuses an existing user found by email and keeps their name', function () {
    $existing = User::factory()->create(['name' => 'Original', 'email' => 'new@example.com']);
    $url = invite($this->trip, $this->organizer, 'New@Example.com');

    $this->actingAs(User::factory()->create())->post($url)->assertRedirect();

    expect(User::count())->toBe(3)
        ->and($existing->fresh()->name)->toBe('Original');
    $this->assertAuthenticatedAs($existing);
});

it('restores a removed member as a plain member with their votes', function () {
    $removed = Member::factory()->organizer()->for($this->trip)->create(['color' => MemberColor::Pink]);
    $vote = IdeaVote::factory()->create(['member_id' => $removed->id]);
    $removed->delete();
    $url = invite($this->trip, $this->organizer, $removed->user->email);

    $this->post($url)->assertRedirect();

    $restored = Member::findOrFail($removed->id);
    expect($restored->role)->toBe(MemberRole::Member)
        ->and($restored->color)->toBe(MemberColor::Pink)
        ->and($restored->votes()->count())->toBe(1)
        ->and(Member::where('trip_id', $this->trip->id)->where('user_id', $removed->user_id)->withTrashed()->count())->toBe(1);
});

it('gives a new member an unused color, or any color when all 8 are taken', function () {
    $taken = collect(MemberColor::cases())->reject(fn ($c) => $c === MemberColor::Teal);
    $this->organizer->update(['color' => $taken->first()]);
    foreach ($taken->skip(1) as $color) {
        Member::factory()->for($this->trip)->create(['color' => $color]);
    }

    $this->post(invite($this->trip, $this->organizer))->assertRedirect();
    expect($this->trip->members()->latest('id')->first()->color)->toBe(MemberColor::Teal);

    $this->post(invite($this->trip, $this->organizer, 'ninth@example.com'))->assertRedirect();
    expect($this->trip->members()->count())->toBe(9);
});
