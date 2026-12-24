<?php

use App\Enums\EventType;
use App\Livewire\DatesList;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2028-06-01 14:00');
    $this->trip = Trip::factory()->create(['starts_on' => '2028-07-17', 'ends_on' => '2028-07-26']);
    $this->member = Member::factory()->for($this->trip)->create();
    $this->datesList = fn (Member $member) => Livewire::actingAs($member->user)->test(DatesList::class, ['trip' => $member->trip]);
});

test('AC8: the Dates page lists upcoming events in date order grouped by month, followed by past events collapsed', function () {
    foreach (['July walk' => '2028-07-02', 'Old news' => '2028-05-01', 'June call' => '2028-06-01', 'Recent news' => '2028-05-31'] as $title => $date) {
        Event::factory()->for($this->trip)->create(['title' => $title, 'date' => $date]);
    }

    ($this->datesList)($this->member)->assertSeeInOrder([
        'June 2028', 'June call',
        'July 2028', 'July walk',
        '<details', 'Past (2)', 'Recent news', 'Old news', '</details>',
    ], false);
});

test('AC7: personal events are visible to the whole trip and show the owner', function () {
    $priya = Member::factory()->for($this->trip)->for(User::factory()->state(['name' => 'Priya']))->create();
    Event::factory()->personal($priya)->create(['title' => 'Flight to Edinburgh', 'date' => '2028-07-16']);

    ($this->datesList)($this->member)->assertSeeInOrder(['Flight to Edinburgh', 'Personal', 'Sun 16 Jul', 'Priya']);
});

it('shows each event\'s relative day and its time with the timezone abbreviation', function () {
    foreach ([['Planning call', '2028-06-01', '20:00'], ['Castle tour', '2028-07-20', '09:30']] as [$title, $date, $time]) {
        Event::factory()->for($this->trip)->create([
            'type' => EventType::Meeting,
            'title' => $title,
            'date' => $date,
            'starts_at' => $this->trip->startsAtFor($date, $time, EventType::Meeting),
        ]);
    }
    Event::factory()->for($this->trip)->create(['title' => 'Passport photos', 'date' => '2028-05-20']);

    ($this->datesList)($this->member)->assertSeeInOrder([
        'Planning call', 'Thu 1 Jun', '8:00 PM CDT', 'today',
        'Castle tour', '9:30 AM BST', 'in 49 days',
        'Passport photos', '12 days ago',
    ]);
});

it('offers edit links only for events the user can change and never for trip-date events from settings', function () {
    $mine = Event::factory()->personal($this->member)->create();
    $meeting = Event::factory()->for($this->trip)->create(['type' => EventType::Meeting]);
    $tripStart = Event::factory()->for($this->trip)->create(['type' => EventType::Trip]);
    $tripStart->forceFill(['system_key' => 'trip_start'])->save();
    $edit = fn (Event $event) => route('trips.dates.edit', [$this->trip, $event]);

    ($this->datesList)($this->member)
        ->assertSeeHtml($edit($mine))
        ->assertDontSeeHtml($edit($meeting))
        ->assertDontSeeHtml($edit($tripStart))
        ->assertSee(route('trips.dates.create', $this->trip));

    ($this->datesList)(Member::factory()->organizer()->for($this->trip)->create())
        ->assertSeeHtml($edit($mine))
        ->assertSeeHtml($edit($meeting))
        ->assertDontSeeHtml($edit($tripStart))
        ->assertSee('Set in trip settings');
});

it('links the idea an event is for, unless the idea was deleted', function () {
    $idea = Idea::factory()->for($this->trip)->create();
    Event::factory()->for($this->trip)->create(['idea_id' => $idea->id]);
    $link = route('trips.ideas.show', [$this->trip, $idea]);

    ($this->datesList)($this->member)->assertSeeHtml($link)->assertSee($idea->title);

    $idea->delete();

    ($this->datesList)($this->member)->assertDontSeeHtml($link);
});

it('does not show another trip\'s events', function () {
    Event::factory()->create(['title' => 'Somebody else\'s deadline', 'date' => '2028-07-01']);

    ($this->datesList)($this->member)->assertDontSee('Somebody else\'s deadline');

    Livewire::actingAs($this->member->user)
        ->test(DatesList::class, ['trip' => Trip::factory()->create()])
        ->assertForbidden();
});
