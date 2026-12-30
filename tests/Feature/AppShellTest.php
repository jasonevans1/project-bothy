<?php

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;

function userIn(Trip $trip, bool $organizer = false): User
{
    $factory = $organizer ? Member::factory()->organizer() : Member::factory();

    return $factory->for($trip)->create()->user;
}

it('redirects guests from the home page and trip pages to login', function () {
    $trip = Trip::factory()->create();

    $this->get('/')->assertRedirect(route('login'));
    $this->get(route('trips.show', $trip))->assertRedirect(route('login'));
});

it('sends a user with one trip straight to that trip', function () {
    $trip = Trip::factory()->create();

    $this->actingAs(userIn($trip))->get('/')->assertRedirect(route('trips.show', $trip));
});

it('lists the trips of a user with several trips', function () {
    $user = User::factory()->create();
    $trips = Trip::factory()->count(2)->create();
    $trips->each(fn (Trip $t) => Member::factory()->for($t)->for($user)->create());

    $this->actingAs($user)->get('/')->assertOk()->assertSee($trips->pluck('name')->all());
});

it('returns 403 on the home page to a user with no active trips', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertForbidden();
});

it('returns 403 when opening a trip the user does not belong to', function () {
    $this->actingAs(userIn(Trip::factory()->create()))
        ->get(route('trips.show', Trip::factory()->create()))->assertForbidden();
});

it('opens the trip, members and profile pages for an organizer', function () {
    $trip = Trip::factory()->create();
    $this->actingAs(userIn($trip, organizer: true));

    $this->get(route('trips.show', $trip))->assertOk();
    $this->get(route('trips.members', $trip))->assertOk();
    $this->get(route('trips.profile', $trip))->assertOk();
});

it('logs a user out and forgets the session', function () {
    $trip = Trip::factory()->create();
    $this->actingAs(userIn($trip))->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('trips.show', $trip))->assertRedirect(route('login'));
});

it('shows the members link to organizers but not to members', function () {
    $trip = Trip::factory()->create();
    $url = route('trips.members', $trip);

    $this->actingAs(userIn($trip, organizer: true))->get(route('trips.show', $trip))->assertSee($url);
    $this->actingAs(userIn($trip))->get(route('trips.show', $trip))->assertDontSee($url);
});

it('marks the current page in the navigation, including its sub-pages', function () {
    $trip = Trip::factory()->create();
    $this->actingAs(userIn($trip, organizer: true));

    $this->get(route('trips.ideas.create', $trip))
        ->assertSee('href="'.route('trips.ideas', $trip).'" aria-current="page">Ideas</a>', false)
        ->assertSee('href="'.route('trips.show', $trip).'">Trip home</a>', false);

    $this->get(route('trips.profile', $trip))
        ->assertSee('href="'.route('trips.profile', $trip).'" aria-current="page">Profile</a>', false);
});
