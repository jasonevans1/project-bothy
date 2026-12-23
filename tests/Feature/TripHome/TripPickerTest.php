<?php

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;

beforeEach(function () {
    $this->pickerUser = function (int $trips = 2): User {
        $user = User::factory()->create();
        Trip::factory()->count($trips)->create()
            ->each(fn (Trip $t) => Member::factory()->for($t)->for($user)->create());

        return $user;
    };
});

test('AC1: a member of one trip lands on its home and a member of several sees a trip picker', function () {
    $single = ($this->pickerUser)(1);
    $this->actingAs($single)->get('/')->assertRedirect(route('trips.show', $single->trips()->first()));

    $multi = ($this->pickerUser)();
    $response = $this->actingAs($multi)->get('/')->assertOk();
    foreach ($multi->trips as $trip) {
        $response->assertSee(route('trips.show', $trip));
    }
});

it("shows each trip's date range or its dates TBD label on the picker", function () {
    $user = ($this->pickerUser)();
    $trip = $user->trips()->first();

    $this->actingAs($user)->get('/')->assertSee($trip->dateLabel());
});

it('shows the All trips link only to users on more than one trip', function () {
    $multi = ($this->pickerUser)();
    $this->actingAs($multi)->get(route('trips.show', $multi->trips()->first()))
        ->assertSee('All trips');

    $single = ($this->pickerUser)(1);
    $this->actingAs($single)->get(route('trips.show', $single->trips()->first()))
        ->assertDontSee('All trips');
});

it('opens the ideas placeholder for members and returns 403 to non-members', function () {
    $user = ($this->pickerUser)(1);
    $trip = $user->trips()->first();

    $this->actingAs($user)->get(route('trips.ideas', $trip))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('trips.ideas', $trip))->assertForbidden();
});

it('shows the not voted by me heading when filtered', function () {
    $user = ($this->pickerUser)(1);
    $trip = $user->trips()->first();

    $this->actingAs($user)->get(route('trips.ideas', $trip))->assertDontSee("Ideas you haven't voted on");
    $this->actingAs($user)->get(route('trips.ideas', [$trip, 'filter' => 'not-voted']))
        ->assertSee('Ideas you haven&#039;t voted on', false);
});
