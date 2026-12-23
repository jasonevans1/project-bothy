<?php

use App\Models\Trip;

$trip = fn (?string $starts = '2028-07-17', ?string $ends = '2028-07-21'): Trip => Trip::factory()->create([
    'starts_on' => $starts,
    'ends_on' => $ends,
    'timezone' => 'Europe/London',
    'planning_timezone' => 'America/Chicago',
]);

it('uses the planning timezone before the trip starts', function () use ($trip) {
    $this->travelTo('2028-07-10 12:00:00');

    expect($trip()->currentTimezone())->toBe('America/Chicago');
});

it('uses the trip timezone from the start date through the end date inclusive', function () use ($trip) {
    foreach (['2028-07-17 12:00:00', '2028-07-19 12:00:00', '2028-07-21 12:00:00'] as $now) {
        $this->travelTo($now);
        expect($trip()->currentTimezone())->toBe('Europe/London');
    }
});

it('uses the planning timezone after the trip ends and when no dates are set', function () use ($trip) {
    $this->travelTo('2028-07-22 12:00:00');
    expect($trip()->currentTimezone())->toBe('America/Chicago');

    $this->travelTo('2028-07-19 12:00:00');
    expect($trip(null, null)->currentTimezone())->toBe('America/Chicago');
});

it('gives today in the current timezone when UTC is already on the next day', function () use ($trip) {
    $this->travelTo('2028-07-10 03:00:00'); // 22:00 on the 9th in Chicago

    $today = $trip()->today();

    expect($today->toDateString())->toBe('2028-07-09')
        ->and($today->timezoneName)->toBe('America/Chicago')
        ->and($today->format('H:i'))->toBe('00:00');
});

it('counts whole days to go until the start date', function () use ($trip) {
    $this->travelTo('2028-07-10 12:00:00');

    expect($trip()->daysToGo())->toBe(7);
});

it('has no countdown when there is no start date or the trip has started', function () use ($trip) {
    $this->travelTo('2028-07-10 12:00:00');
    expect($trip(null, null)->daysToGo())->toBeNull();

    $this->travelTo('2028-07-17 12:00:00');
    expect($trip()->daysToGo())->toBeNull();

    $this->travelTo('2028-07-30 12:00:00');
    expect($trip()->daysToGo())->toBeNull();
});

it('is under way on the start date just after midnight in the trip timezone', function () use ($trip) {
    $this->travelTo('2028-07-16 23:30:00'); // 00:30 BST on the 17th

    expect($trip()->isUnderway())->toBeTrue();
});

it('counts days to go from the planning timezone date late in the evening', function () use ($trip) {
    $this->travelTo('2028-07-11 03:00:00'); // 22:00 on the 10th in Chicago

    expect($trip()->daysToGo())->toBe(7);
});

it('labels the dates as a range, a single day, a cross-year range, the TBD label or Dates TBD', function () use ($trip) {
    expect($trip()->dateLabel())->toBe('17 Jul – 21 Jul 2028')
        ->and($trip('2028-07-17', null)->dateLabel())->toBe('17 Jul 2028')
        ->and($trip('2028-07-17', '2028-07-17')->dateLabel())->toBe('17 Jul 2028')
        ->and($trip('2027-12-28', '2028-01-03')->dateLabel())->toBe('28 Dec 2027 – 3 Jan 2028')
        ->and($trip(null, null)->dateLabel())->toBe('Dates TBD');

    $tbd = $trip(null, null);
    $tbd->dates_tbd_label = 'Summer 2028';
    expect($tbd->dateLabel())->toBe('Summer 2028');
});
