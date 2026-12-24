<?php

use App\Models\Event;
use App\Models\Member;
use App\Models\Todo;
use App\Models\Trip;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
});

it('serves the to-dos, dates and settings pages to the right people', function () {
    $todo = Todo::factory()->for($this->trip)->create(['created_by' => $this->member->id]);
    $event = Event::factory()->personal($this->member)->create();
    $pages = [
        [route('trips.todos', $this->trip), 'To-dos'],
        [route('trips.todos.create', $this->trip), 'New to-do'],
        [route('trips.todos.edit', [$this->trip, $todo]), 'Edit to-do'],
        [route('trips.dates', $this->trip), 'Dates'],
        [route('trips.dates.create', $this->trip), 'New date'],
        [route('trips.dates.edit', [$this->trip, $event]), 'Edit date'],
    ];
    $settings = [route('trips.settings', $this->trip), 'Trip settings'];

    $this->actingAs($this->member->user);
    foreach ($pages as [$url, $heading]) {
        $this->get($url)->assertOk()->assertSee($heading);
    }

    $this->actingAs($this->organizer->user);
    foreach ([...$pages, $settings] as [$url, $heading]) {
        $this->get($url)->assertOk()->assertSee($heading);
    }

    $this->actingAs(Member::factory()->organizer()->create()->user);
    foreach ([...$pages, $settings] as [$url]) {
        $this->get($url)->assertForbidden();
    }
});

it('returns 403 for the settings page to a member who is not an organizer', function () {
    $this->actingAs($this->member->user)->get(route('trips.settings', $this->trip))->assertForbidden();
});

it("returns 404 for another trip's to-do or event in the edit routes", function () {
    // On both trips, so only the URL scoping can turn the request away.
    $other = Trip::factory()->create();
    Member::factory()->organizer()->for($other)->for($this->organizer->user)->create();
    $todo = Todo::factory()->for($other)->create();
    $event = Event::factory()->for($other)->create();
    $this->actingAs($this->organizer->user);

    $this->get(route('trips.todos.edit', [$this->trip, $todo]))->assertNotFound();
    $this->get(route('trips.dates.edit', [$this->trip, $event]))->assertNotFound();
});

it('shows To-dos and Dates in the header and Settings only to organizers', function () {
    $settings = 'href="'.route('trips.settings', $this->trip).'">Settings</a>';

    $this->actingAs($this->member->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder([
            '>Matrix</a>',
            'href="'.route('trips.todos', $this->trip).'">To-dos</a>',
            'href="'.route('trips.dates', $this->trip).'">Dates</a>',
        ], false)
        ->assertDontSee($settings, false);

    $this->actingAs($this->organizer->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder(['>Members</a>', $settings], false);
});

it('links the trip home to-do and deadline lists to the new pages', function () {
    $this->actingAs($this->member->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder([
            'Needs your attention',
            'href="'.route('trips.todos', $this->trip).'">All to-dos</a>',
            'href="'.route('trips.dates', $this->trip).'">All dates</a>',
            'Activity',
        ], false);
});

it('does not mark a to-do due today as overdue on the trip home before the trip', function () {
    $this->trip->update(['planning_timezone' => 'America/Chicago']);
    $this->travelTo('2028-06-02 02:00:00'); // 9 PM on 1 June in Chicago
    Todo::factory()->for($this->trip)->create(['title' => 'Renew passport', 'assignee_id' => $this->member->id, 'due_on' => '2028-06-01']);

    $this->actingAs($this->member->user)->get(route('trips.show', $this->trip))
        ->assertSee('Renew passport')
        ->assertDontSee('overdue');
});
