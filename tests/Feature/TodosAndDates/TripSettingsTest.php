<?php

use App\Enums\EventType;
use App\Livewire\TripSettings;
use App\Models\Event;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
    $this->settingsPage = fn (Member $member): Testable => Livewire::actingAs($member->user)->test(TripSettings::class, ['trip' => $member->trip->fresh()]);
});

test('AC10: setting the trip dates creates or updates the trip start and end events, clearing them removes them, and other trip events are never touched', function () {
    $golf = Event::factory()->for($this->trip)->create(['type' => EventType::Trip, 'title' => 'Golf block', 'date' => '2028-07-21'])->fresh();
    $systemEvents = fn (): array => $this->trip->events()->whereNotNull('system_key')->orderBy('date')->get()
        ->map(fn (Event $e): array => [$e->system_key, $e->title, $e->type, $e->date->toDateString(), $e->starts_at])->all();

    ($this->settingsPage)($this->organizer)->set('starts_on', '2028-07-17')->set('ends_on', '2028-07-26')->call('save')->assertHasNoErrors();

    expect($systemEvents())->toBe([
        ['trip_start', 'Trip starts', EventType::Trip, '2028-07-17', null],
        ['trip_end', 'Trip ends', EventType::Trip, '2028-07-26', null],
    ]);
    $ids = $this->trip->events()->orderBy('id')->pluck('id')->all();

    ($this->settingsPage)($this->organizer)->set('starts_on', '2028-07-18')->set('ends_on', '2028-07-27')->call('save');

    expect(array_column($systemEvents(), 3))->toBe(['2028-07-18', '2028-07-27'])
        ->and($this->trip->events()->orderBy('id')->pluck('id')->all())->toBe($ids);

    ($this->settingsPage)($this->organizer)->set('ends_on', '2028-07-18')->call('save');

    expect(array_column($systemEvents(), 0))->toBe(['trip_start']);

    ($this->settingsPage)($this->organizer)->set('ends_on', '2028-07-27')->call('save');
    ($this->settingsPage)($this->organizer)->set('ends_on', '')->call('save');

    expect(array_column($systemEvents(), 0))->toBe(['trip_start']);

    ($this->settingsPage)($this->organizer)->set('starts_on', '')->call('save')->assertHasNoErrors();

    expect($systemEvents())->toBe([])
        ->and($this->trip->events()->sole()->getAttributes())->toBe($golf->getAttributes());
});

test('AC13: organizers set both timezones, which must be valid, and changing them never moves a timed event\'s moment', function () {
    $event = Event::factory()->for($this->trip)->create(['type' => EventType::Meeting, 'date' => '2028-07-10', 'starts_at' => '2028-07-11 00:00:00']);

    ($this->settingsPage)($this->organizer)->set('timezone', 'Mars/Olympus')->set('planning_timezone', '')->call('save')
        ->assertHasErrors(['timezone', 'planning_timezone']);
    ($this->settingsPage)($this->organizer)->set('planning_timezone', 'Nowhere')->call('save')->assertHasErrors('planning_timezone');

    expect($this->trip->fresh()->only('timezone', 'planning_timezone'))
        ->toBe(['timezone' => 'Europe/London', 'planning_timezone' => 'America/Chicago']);

    ($this->settingsPage)($this->organizer)->set('timezone', 'Europe/Dublin')->set('planning_timezone', 'America/New_York')->call('save')
        ->assertHasNoErrors()->assertSet('saved', true);

    expect($this->trip->fresh()->only('timezone', 'planning_timezone'))
        ->toBe(['timezone' => 'Europe/Dublin', 'planning_timezone' => 'America/New_York'])
        ->and($event->fresh()->starts_at->toDateTimeString())->toBe('2028-07-11 00:00:00');
});

it('recalculates the local day of a timed event when the timezones or dates change', function () {
    // 03:00 UTC on 11 July: 10 July in Chicago, 11 July in London and Tokyo.
    $event = Event::factory()->for($this->trip)->create(['type' => EventType::Meeting, 'date' => '2028-07-10', 'starts_at' => '2028-07-11 03:00:00']);
    $date = fn (): string => $event->fresh()->date->toDateString();

    ($this->settingsPage)($this->organizer)->set('planning_timezone', 'Asia/Tokyo')->call('save');
    expect($date())->toBe('2028-07-11');

    ($this->settingsPage)($this->organizer)->set('planning_timezone', 'America/Chicago')->call('save');
    expect($date())->toBe('2028-07-10');

    ($this->settingsPage)($this->organizer)->set('starts_on', '2028-07-11')->set('ends_on', '2028-07-12')->call('save');
    expect($date())->toBe('2028-07-11')
        ->and($event->fresh()->starts_at->toDateTimeString())->toBe('2028-07-11 03:00:00');
});

it('rejects an end date before the start date', function () {
    ($this->settingsPage)($this->organizer)->set('starts_on', '2028-07-17')->set('ends_on', '2028-07-16')->call('save')
        ->assertHasErrors('ends_on');
    ($this->settingsPage)($this->organizer)->set('ends_on', '2028-07-16')->call('save')->assertHasErrors('starts_on');

    expect($this->trip->fresh()->starts_on)->toBeNull()
        ->and($this->trip->fresh()->ends_on)->toBeNull()
        ->and($this->trip->events()->count())->toBe(0);
});

it('saves the trip name, description and the dates TBD label', function () {
    ($this->settingsPage)($this->organizer)->set('name', '')->call('save')->assertHasErrors('name');

    ($this->settingsPage)($this->organizer)->set('name', 'Scotland 2028')->set('description', 'Golf and castles')->set('dates_tbd_label', 'Summer 2028')->call('save')
        ->assertHasNoErrors();

    expect($this->trip->fresh()->only('name', 'description', 'dates_tbd_label'))->toBe(['name' => 'Scotland 2028', 'description' => 'Golf and castles', 'dates_tbd_label' => 'Summer 2028']);

    $this->actingAs($this->organizer->user)->get(route('trips.settings', $this->trip))
        ->assertOk()
        ->assertSeeInOrder(['Trip name', 'Description', 'Start date', 'End date', 'Dates TBD label', 'Trip timezone', 'Planning timezone', 'Save'])
        ->assertSee('value="Pacific/Auckland"', false);
});

it('refuses a member who is not an organizer', function () {
    $member = Member::factory()->for($this->trip)->create();

    ($this->settingsPage)($member)->assertForbidden();
    $this->actingAs($member->user)->get(route('trips.settings', $this->trip))->assertForbidden();

    $page = ($this->settingsPage)($this->organizer)->set('name', 'Hijacked');
    $this->actingAs($member->user);
    $page->call('save')->assertForbidden();

    expect($this->trip->fresh()->name)->not->toBe('Hijacked');
});
