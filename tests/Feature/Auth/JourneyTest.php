<?php

use App\Actions\RemoveMember;
use App\Livewire\ManageMembers;
use App\Livewire\RequestLoginLink;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\LoginLink;
use App\Notifications\TripInvite;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutDefer();
    Notification::fake();
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
});

function inviteUrl(Trip $trip, User $organizer, string $email = 'new@example.com'): string
{
    Livewire::actingAs($organizer)->test(ManageMembers::class, ['trip' => $trip])
        ->set('name', 'Newbie')->set('email', $email)->call('invite')->assertHasNoErrors();
    $url = '';
    Notification::assertSentOnDemand(TripInvite::class, function (TripInvite $n) use (&$url) {
        $url = $n->url;

        return true;
    });
    Notification::fake();

    return $url;
}

function loginUrl(string $email): string
{
    Livewire::test(RequestLoginLink::class)->set('email', $email)->call('send');
    $url = '';
    Notification::assertSentTo(User::where('email', $email)->firstOrFail(), LoginLink::class, function (LoginLink $n) use (&$url) {
        $url = $n->url;

        return true;
    });
    Notification::fake();

    return $url;
}

it('takes someone from invite to member to a later login using only emailed links', function () {
    $this->post(inviteUrl($this->trip, $this->organizer->user))->assertRedirect(route('trips.show', $this->trip));
    $user = User::where('email', 'new@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    $this->get(route('trips.show', $this->trip))->assertOk();

    $this->post(route('logout'))->assertRedirect();
    $this->assertGuest();

    $this->post(loginUrl('new@example.com'))->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

it('locks out a removed member and lets them back in after a new invite', function () {
    $this->post(inviteUrl($this->trip, $this->organizer->user));
    $user = User::where('email', 'new@example.com')->firstOrFail();
    app(RemoveMember::class)->handle($user->memberIn($this->trip->id));

    $this->get(route('trips.show', $this->trip))->assertForbidden();
    $this->post(route('logout'));

    $this->post(inviteUrl($this->trip, $this->organizer->user))->assertRedirect(route('trips.show', $this->trip));
    $this->get(route('trips.show', $this->trip))->assertOk();
    expect($user->fresh()->memberIn($this->trip->id))->not->toBeNull();
});

it('emails links that start with the configured app URL', function () {
    config(['app.url' => 'https://scotland.example.test']);

    expect(inviteUrl($this->trip, $this->organizer->user))->toStartWith('https://scotland.example.test/invites/');
    expect(loginUrl($this->organizer->user->email))->toStartWith('https://scotland.example.test/login/');
});
