<?php

use App\Enums\BlockStatus;
use App\Enums\EventType;
use App\Enums\MemberColor;
use App\Livewire\StatusBlocks;
use App\Livewire\TripHome;
use App\Models\Activity;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create(['name' => 'Scotland 2028', 'timezone' => 'Europe/London', 'planning_timezone' => 'Europe/London']);
    $this->user = Member::factory()->for($this->trip)->create()->user;
});

it('AC2: the home shows the trip name, description, the date range or dates TBD label, and a countdown when a start date is set', function () {
    $this->travelTo('2028-07-15 12:00:00');
    $this->trip->update(['description' => 'Golf and castles', 'starts_on' => '2028-07-17', 'ends_on' => '2028-07-26']);

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSee('Scotland 2028')
        ->assertSee('Golf and castles')
        ->assertSee($this->trip->dateLabel())
        ->assertSee('2 days to go');

    $this->trip->update(['starts_on' => null, 'ends_on' => null]);

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSee('Dates TBD')
        ->assertDontSee('to go');
});

it('AC3: the home lists members with their name, color dot and role', function () {
    $organizer = Member::factory()->organizer()->for($this->trip)->for(User::factory()->state(['name' => 'Alex']))->create(['color' => MemberColor::Teal]);

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder(['Alex', 'Organizer'])
        ->assertSee($organizer->color->dotClass())
        ->assertSee('Member');
});

it('it leaves out removed members from the member list', function () {
    $gone = Member::factory()->for($this->trip)->for(User::factory()->state(['name' => 'Gone Gordon']))->create();
    $gone->delete();

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertDontSee('Gone Gordon');
});

it('AC4: the home shows status blocks with title, status and note', function () {
    StatusBlock::factory()->for($this->trip)->create(['title' => 'Flights', 'status' => BlockStatus::UnderReview, 'note' => 'Waiting on fares']);

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder(['Flights', 'Waiting on fares', BlockStatus::UnderReview->label()]);
});

it('AC6: the home shows unvoted ideas linking to the filtered board, due to-dos and upcoming deadlines', function () {
    $this->travelTo('2028-06-01 12:00:00');
    $member = $this->trip->members()->firstOrFail();
    Idea::factory()->for($this->trip)->count(2)->create();
    Todo::factory()->for($this->trip)->create(['title' => 'Renew passport', 'assignee_id' => $member->id, 'due_on' => '2028-05-30']);
    Event::factory()->for($this->trip)->create(['type' => EventType::Deadline, 'title' => 'Golf deposit due', 'date' => '2028-06-20']);

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSee("2 ideas you haven't voted on")
        ->assertSee(e(route('trips.ideas', [$this->trip, 'filter' => 'not-voted'])), false)
        ->assertSeeInOrder(['Renew passport', 'overdue'])
        ->assertSeeInOrder(['Golf deposit due', '20 Jun'])
        ->assertDontSee('Nothing needs you right now');
});

it('it shows empty states when there is nothing to attend to and no activity', function () {
    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSee('Nothing needs you right now')
        ->assertSee('No activity yet');
});

it('AC7: the home shows the latest 20 activity entries with who and relative time', function () {
    $this->travelTo('2028-06-01 12:00:00');
    $member = $this->trip->members()->firstOrFail();
    foreach (range(1, 21) as $i) {
        $this->travelTo(now()->addMinute());
        Activity::factory()->for($this->trip)->for($member)->ideaAdded("Idea number {$i}")->create();
    }
    $this->travelTo(now()->addHours(2));

    $response = $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder([$member->user->name.' added Idea number 21', '2 hours ago', 'Idea number 20']);

    expect(substr_count((string) $response->getContent(), ' added Idea number'))->toBe(20);
});

it('AC8: a member of trip A gets a 403 opening trip B\'s home', function () {
    $other = Trip::factory()->create();

    $this->actingAs($this->user)->get(route('trips.show', $other))->assertForbidden();
});

it('refuses status block actions and the ideas page for another trip', function () {
    $other = Trip::factory()->create();
    $block = StatusBlock::factory()->for($other)->create();
    $organizerOfA = Member::factory()->organizer()->for($this->trip)->create()->user;

    $this->actingAs($organizerOfA)->get(route('trips.ideas', $other))->assertForbidden();
    Livewire::actingAs($organizerOfA)->test(StatusBlocks::class, ['trip' => $other])->assertForbidden();
    Livewire::actingAs($organizerOfA)->test(StatusBlocks::class, ['trip' => $this->trip])
        ->call('moveUp', $block->id)->assertNotFound();
    expect($block->fresh()->position)->toBe(0);
});

it('AC9: the home is built for 375px with a viewport tag and no fixed-width layout', function () {
    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false);

    foreach (['livewire/trip-home', 'livewire/status-blocks', 'livewire/dates-calendar', 'layouts/app', 'trips/index'] as $view) {
        $source = file_get_contents(resource_path("views/{$view}.blade.php"));
        expect($source)->not->toMatch('/\b(min-)?w-\[\d+px\]|<table/');
    }
});

it('puts Needs your attention first, counting each thing listed in it', function () {
    $this->travelTo('2028-06-01 12:00:00');
    Idea::factory()->for($this->trip)->count(2)->create();
    Event::factory()->for($this->trip)->create(['type' => EventType::Deadline, 'title' => 'Golf deposit due', 'date' => '2028-06-20']);
    StatusBlock::factory()->for($this->trip)->create();

    $this->actingAs($this->user)->get(route('trips.show', $this->trip))
        ->assertSeeInOrder(['Needs your attention', '2', 'Planning status', 'Members', 'Activity']);
});

it('AC10: trip URLs use a readable slug that is unique and survives a rename', function () {
    $second = Trip::factory()->create(['name' => 'Scotland 2028']);
    $this->trip->update(['name' => 'Renamed']);

    expect($this->trip->fresh()->slug)->toBe('scotland-2028')
        ->and($second->slug)->toBe('scotland-2028-2')
        ->and(Trip::factory()->create(['name' => '🏴'])->slug)->toBe('trip');

    $this->actingAs($this->user)->get('/trips/scotland-2028')->assertOk();
    $this->actingAs($this->user)->get("/trips/{$this->trip->id}")->assertNotFound();
});

it('marks a to-do done and assigns an unassigned one to me from Needs your attention', function () {
    $member = $this->trip->members()->firstOrFail();
    $mine = Todo::factory()->for($this->trip)->create(['assignee_id' => $member->id]);
    $open = Todo::factory()->for($this->trip)->create();

    Livewire::actingAs($this->user)->test(TripHome::class, ['trip' => $this->trip])
        ->assertSee('To-do, unassigned')
        ->call('completeTodo', $mine->id)->call('claimTodo', $open->id)
        ->assertDontSee('To-do, unassigned')->assertSee('To-do assigned to you');

    expect($mine->fresh()->done_by)->toBe($member->id)->and($open->fresh()->assignee_id)->toBe($member->id);
});

it('does not take a to-do someone else already claimed', function () {
    $other = Member::factory()->for($this->trip)->create();
    $todo = Todo::factory()->for($this->trip)->create(['assignee_id' => $other->id]);

    Livewire::actingAs($this->user)->test(TripHome::class, ['trip' => $this->trip])->call('claimTodo', $todo->id);

    expect($todo->fresh()->assignee_id)->toBe($other->id);
});

it('lets only an organizer mark a settled planning item done, and refuses other trips\' items', function () {
    $organizer = Member::factory()->organizer()->for($this->trip)->create();
    $block = StatusBlock::factory()->for($this->trip)->create(['title' => 'Trip dates']);
    Todo::factory()->for($this->trip)->create(['title' => 'Confirm dates', 'status_block_id' => $block->id, 'done_at' => now(), 'done_by' => $organizer->id]);
    $home = fn ($user) => Livewire::actingAs($user)->test(TripHome::class, ['trip' => $this->trip]);

    $home($this->user)->assertDontSee('look settled')->call('completeBlock', $block->id)->assertForbidden();
    foreach (['completeBlock' => StatusBlock::factory()->create(), 'completeTodo' => Todo::factory()->create(), 'claimTodo' => Todo::factory()->create()] as $action => $foreign) {
        $home($organizer->user)->call($action, $foreign->id)->assertNotFound();
    }
    $home($organizer->user)->assertSee('Trip dates look settled')->assertSee('You completed Confirm dates')
        ->call('completeBlock', $block->id)->assertDontSee('look settled')->assertDispatched('planning-changed');

    expect($block->fresh()->status)->toBe(BlockStatus::Done);
});
