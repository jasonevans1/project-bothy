<?php

use App\Enums\EventType;
use App\Livewire\DatesCalendar;
use App\Models\Event;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-31 18:00:00');
    $this->trip = Trip::factory()->create(['starts_on' => '2028-07-15', 'ends_on' => '2028-07-24']);
    $this->member = Member::factory()->for($this->trip)->create();
    $this->calendar = fn () => Livewire::actingAs($this->member->user)->test(DatesCalendar::class, ['trip' => $this->trip]);
});

it('AC11: the calendar opens on the month the trip starts and lists only that month\'s dates', function () {
    foreach (['Golf block starts' => '2028-07-17', 'June call' => '2028-06-30', 'August call' => '2028-08-01'] as $title => $date) {
        Event::factory()->for($this->trip)->create(['type' => EventType::Trip, 'title' => $title, 'date' => $date]);
    }

    ($this->calendar)()->assertSee('July 2028')->assertSee('Golf block starts')->assertDontSee('June call')->assertDontSee('August call')
        ->call('previousMonth')->assertSee('June 2028')->assertSee('June call')
        ->call('nextMonth')->call('nextMonth')->assertSee('August 2028')->assertSee('August call');
});

it('opens on this month when the trip has no dates or is under way', function () {
    $this->trip->update(['starts_on' => null, 'ends_on' => null]);
    ($this->calendar)()->assertSee('December 2026');

    $this->trip->update(['starts_on' => '2026-11-28', 'ends_on' => '2027-01-05']);
    ($this->calendar)()->assertSee('December 2026');
});

it('shows the next deadline, not past ones or other kinds of date', function () {
    foreach ([['deadline', 'Past', '2026-12-30'], ['window', 'Window', '2027-01-02'], ['deadline', 'Book tee time', '2027-07-15'], ['deadline', 'Later', '2027-08-01']] as [$type, $title, $date]) {
        Event::factory()->for($this->trip)->create(['type' => EventType::from($type), 'title' => $title, 'date' => $date]);
    }

    ($this->calendar)()->assertSeeInOrder(['Next deadline in 196 days', 'Book tee time', 'Thu 15 Jul 2027'])
        ->assertDontSee('Past')->assertDontSee('Later');
});

it('refuses people who are not on the trip, including someone removed with the page open', function () {
    Livewire::actingAs(Member::factory()->create()->user)->test(DatesCalendar::class, ['trip' => $this->trip])->assertForbidden();

    $open = ($this->calendar)();
    $this->member->delete();
    $open->call('nextMonth')->assertForbidden();
});
