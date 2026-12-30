<?php

use App\Livewire\IdeaForm;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->creator = Member::factory()->for($this->trip)->create();
    $this->idea = Idea::factory()->for($this->trip)->create(['created_by' => $this->creator->id, 'title' => 'Walk the Quiraing']);
    $this->urls = fn (): array => [
        route('trips.ideas', $this->trip),
        route('trips.ideas.create', $this->trip),
        route('trips.ideas.show', [$this->trip, $this->idea]),
        route('trips.ideas.edit', [$this->trip, $this->idea]),
    ];
});

it('opens the board, add form, detail and edit pages for a member allowed to use them', function () {
    $organizer = Member::factory()->organizer()->for($this->trip)->create();

    foreach ([$this->creator, $organizer] as $member) {
        foreach (($this->urls)() as $url) {
            $this->actingAs($member->user)->get($url)->assertOk();
        }
    }

    $this->get(route('trips.ideas.show', [$this->trip, $this->idea]))->assertSee('Walk the Quiraing');
});

it('returns 403 on every idea route to a user who is not on the trip', function () {
    $outsider = Member::factory()->organizer()->create()->user;

    foreach (($this->urls)() as $url) {
        $this->actingAs($outsider)->get($url)->assertForbidden();
    }
});

it('returns 403 on the edit page to a member who neither created the idea nor organizes the trip', function () {
    $other = Member::factory()->for($this->trip)->create()->user;

    $this->actingAs($other)->get(route('trips.ideas.edit', [$this->trip, $this->idea]))->assertForbidden();
});

it("returns 404 for an idea of another trip under this trip's URL and for a deleted idea", function () {
    // On both trips, so only the URL scoping can turn the request away.
    $other = Trip::factory()->create();
    Member::factory()->organizer()->for($other)->for($this->creator->user)->create();
    $foreign = Idea::factory()->for($other)->create();
    $this->actingAs($this->creator->user);

    $this->get(route('trips.ideas.show', [$this->trip, $foreign]))->assertNotFound();
    $this->get(route('trips.ideas.edit', [$this->trip, $foreign]))->assertNotFound();

    $this->idea->delete();

    $this->get(route('trips.ideas.show', [$this->trip, $this->idea]))->assertNotFound();
    $this->get(route('trips.ideas.edit', [$this->trip, $this->idea]))->assertNotFound();
});

it('routes /ideas/new to the add form, not to an idea', function () {
    $this->actingAs($this->creator->user)->get("/trips/{$this->trip->slug}/ideas/new")
        ->assertOk()
        ->assertSeeLivewire(IdeaForm::class);
});

it('keeps the not-voted heading on the board', function () {
    $this->actingAs($this->creator->user);

    $this->get(route('trips.ideas', $this->trip))->assertDontSee("Ideas you haven't voted on");
    $this->get(route('trips.ideas', [$this->trip, 'filter' => 'not-voted']))->assertSee("Ideas you haven't voted on");
});

it('shows an Ideas link in the header', function () {
    $this->actingAs($this->creator->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder(['Trip home</a>', 'href="'.route('trips.ideas', $this->trip).'">Ideas</a>'], false);
});
