<?php

use App\Enums\EventType;
use App\Livewire\DatesCalendar;
use App\Models\Event;
use App\Models\Member;
use App\Models\Trip;
use Dom\HTMLDocument;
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

it('shades the trip days and marks the days with added dates, but not the trip\'s own start and end', function () {
    Event::factory()->for($this->trip)->create(['date' => '2028-07-17']);
    Event::factory()->for($this->trip)->create(['date' => '2028-07-28']);
    Event::factory()->for($this->trip)->create(['type' => EventType::Trip, 'date' => '2028-07-15'])->forceFill(['system_key' => 'trip_start'])->save();

    $html = ($this->calendar)()->assertSeeHtml('aria-label="Previous month"')->assertSeeHtml('aria-label="Next month"')->html();
    $cells = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll('.grid-cols-7 > span');
    $days = fn (string $selector) => collect(iterator_to_array($cells))
        ->filter(fn ($cell) => $cell->matches($selector))
        ->map(fn ($cell) => (int) trim($cell->textContent))->values()->all();

    expect($days('.bg-zinc-200'))->toBe(range(15, 24))
        ->and($days(':has(b)'))->toBe([17, 28]);

    // July 2028 starts on a Saturday: seven weekday names from Sunday, then six blanks.
    expect(trim($cells[0]->textContent))->toBe('Sun')->and(trim($cells[13]->textContent))->toBe('1');
});

it('shows a key on the Dates page and the month\'s dates beside the form, both opening on the trip\'s first month', function () {
    $this->trip->update(['starts_on' => '2026-11-28', 'ends_on' => '2027-01-05']);
    Event::factory()->for($this->trip)->create(['type' => EventType::Deadline, 'title' => 'Pack bags', 'date' => '2026-11-27']);
    $on = fn (string $page) => Livewire::actingAs($this->member->user)->test(DatesCalendar::class, ['trip' => $this->trip, 'page' => $page]);

    $on('dates')->assertSee('November 2026')->assertSee('Date added')->assertDontSee('Pack bags')->assertDontSee('All dates');
    $on('form')->assertSee('November 2026')->assertSee('Pack bags')->assertDontSee('Date added')->assertDontSee('All dates');

    $this->trip->update(['starts_on' => null, 'ends_on' => null]);
    $on('dates')->assertSee('December 2026');
});
