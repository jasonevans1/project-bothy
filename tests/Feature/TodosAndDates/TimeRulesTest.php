<?php

use App\Enums\EventType;
use App\Models\Event;
use App\Models\Trip;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->trip = Trip::factory()->create(['starts_on' => '2028-07-17', 'ends_on' => '2028-07-28']);
});

it('uses the trip timezone for trip events and events during the trip, and the planning timezone otherwise', function () {
    $zone = fn (string $date, EventType $type = EventType::Meeting) => $this->trip->eventTimezone($date, $type);

    expect($zone('2027-03-15', EventType::Trip))->toBe('Europe/London')
        ->and($zone('2028-07-16'))->toBe('America/Chicago')
        ->and($zone('2028-07-17'))->toBe('Europe/London')
        ->and($zone('2028-07-28'))->toBe('Europe/London')
        ->and($zone('2028-07-29'))->toBe('America/Chicago');

    $this->trip->ends_on = null;
    expect($zone('2028-07-17'))->toBe('Europe/London')
        ->and($zone('2028-07-18'))->toBe('America/Chicago');

    $this->trip->starts_on = null;
    expect($zone('2028-07-17'))->toBe('America/Chicago');
});

it('stores a local date and time as the matching UTC moment', function () {
    $event = Event::factory()->for($this->trip)->create([
        'type' => EventType::Meeting,
        'date' => '2027-03-15',
        'starts_at' => $this->trip->startsAtFor('2027-03-15', '19:00', EventType::Meeting),
    ]);

    expect($event->fresh()->starts_at->format('Y-m-d H:i'))->toBe('2027-03-16 00:00')
        ->and($this->trip->startsAtFor('2027-01-15', '19:00', EventType::Meeting)->format('Y-m-d H:i'))->toBe('2027-01-16 01:00')
        ->and($this->trip->startsAtFor('2028-07-20', '09:30', EventType::Meeting)->format('Y-m-d H:i'))->toBe('2028-07-20 08:30');
});

it('works out the local day of a timed event from its UTC moment', function () {
    $day = fn (string $utc, EventType $type = EventType::Meeting) => $this->trip->localDateFor(CarbonImmutable::parse($utc), $type);

    // 7 PM in Chicago is already the next day in UTC and London.
    expect($day('2027-03-16 00:00'))->toBe('2027-03-15')
        ->and($day('2027-03-16 00:00', EventType::Trip))->toBe('2027-03-16')
        // 00:30 in London on the first day of the trip, still the day before in Chicago.
        ->and($day('2028-07-16 23:30'))->toBe('2028-07-17')
        // 00:30 in London the day after the trip ends.
        ->and($day('2028-07-28 23:30'))->toBe('2028-07-28');
});

it('AC9: each event shows in N days, today or N days ago, counted from today in the current timezone', function () {
    // 9 PM on 15 March in Chicago, already the 16th in UTC.
    $this->travelTo('2027-03-16 02:00:00');

    expect($this->trip->relativeDay('2027-03-15'))->toBe('today')
        ->and($this->trip->relativeDay('2027-03-16'))->toBe('in 1 day')
        ->and($this->trip->relativeDay('2027-03-18'))->toBe('in 3 days')
        ->and($this->trip->relativeDay('2027-03-14'))->toBe('1 day ago')
        ->and($this->trip->relativeDay(CarbonImmutable::parse('2027-03-05')))->toBe('10 days ago');

    // During the trip, today is the London day.
    $this->travelTo('2028-07-19 23:30:00');

    expect($this->trip->relativeDay('2028-07-20'))->toBe('today');
});

it('AC14: displayed times include their timezone abbreviation', function () {
    $label = function (string $date, string $time, EventType $type = EventType::Meeting) {
        $event = Event::factory()->for($this->trip)->create([
            'type' => $type,
            'date' => $date,
            'starts_at' => $this->trip->startsAtFor($date, $time, $type),
        ]);

        return $event->fresh()->load('trip')->timeLabel();
    };

    expect($label('2027-03-15', '19:00'))->toBe('7:00 PM CDT')
        ->and($label('2027-01-15', '19:00'))->toBe('7:00 PM CST')
        ->and($label('2028-07-20', '09:30', EventType::Trip))->toBe('9:30 AM BST');
});

it('shows no time for an all-day event', function () {
    expect(Event::factory()->for($this->trip)->create()->timeLabel())->toBeNull();
});
