<?php

use App\Actions\DeleteEvent;
use App\Actions\SaveEvent;
use App\Enums\ActivityType;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->trip = $this->member->trip;
    $this->trip->update(['starts_on' => '2028-06-10', 'ends_on' => '2028-06-20']);
    $this->data = fn (array $overrides = []) => [
        'type' => EventType::Meeting,
        'title' => 'Planning call',
        'date' => '2028-03-01',
        'time' => null,
        'notes' => null,
        'idea_id' => null,
        ...$overrides,
    ];
});

it('keeps a timed event\'s moment when only its title or notes change', function () {
    // 02:00 BST the night after the trip ends: the stored day is outside the trip, so it displays in Chicago.
    $event = Event::factory()->for($this->trip)->create(['date' => '2028-06-21', 'starts_at' => '2028-06-21 01:00:00']);

    app(SaveEvent::class)->handle($this->trip, $this->member, ($this->data)([
        'type' => EventType::Deadline,
        'title' => 'Renamed',
        'date' => '2028-06-21',
        'time' => '20:00',
        'notes' => 'Bring cash',
    ]), $event);

    expect($event->fresh())
        ->title->toBe('Renamed')
        ->notes->toBe('Bring cash')
        ->and($event->fresh()->starts_at->toDateTimeString())->toBe('2028-06-21 01:00:00');
});

it('creates an all-day event with a type, title, date, notes and idea', function () {
    $idea = Idea::factory()->for($this->trip)->create();

    $event = app(SaveEvent::class)->handle($this->trip, $this->member, ($this->data)([
        'notes' => 'On Zoom',
        'idea_id' => $idea->id,
    ]))->fresh();

    expect($event)
        ->trip_id->toBe($this->trip->id)
        ->created_by->toBe($this->member->id)
        ->owner_member_id->toBeNull()
        ->type->toBe(EventType::Meeting)
        ->title->toBe('Planning call')
        ->notes->toBe('On Zoom')
        ->idea_id->toBe($idea->id)
        ->starts_at->toBeNull()
        ->and($event->date->toDateString())->toBe('2028-03-01');
});

it('stores a timed event\'s start in UTC from the event\'s timezone', function () {
    $save = fn (string $date) => app(SaveEvent::class)
        ->handle($this->trip, $this->member, ($this->data)(['date' => $date, 'time' => '19:00']))
        ->fresh();

    expect($save('2028-03-01')->starts_at->toDateTimeString())->toBe('2028-03-02 01:00:00')
        ->and($save('2028-03-01')->date->toDateString())->toBe('2028-03-01')
        ->and($save('2028-06-12')->starts_at->toDateTimeString())->toBe('2028-06-12 18:00:00');
});

it('makes the creator the owner of a personal event', function () {
    $event = app(SaveEvent::class)->handle($this->trip, $this->member, ($this->data)(['type' => EventType::Personal]));

    expect($event->fresh()->owner_member_id)->toBe($this->member->id);
});

it('adds an activity entry when a deadline is created', function () {
    $event = app(SaveEvent::class)->handle($this->trip, $this->member, ($this->data)(['type' => EventType::Deadline, 'title' => 'Pay deposit']));
    app(SaveEvent::class)->handle($this->trip, $this->member, ($this->data)());

    $activity = $this->trip->activities()->sole();

    expect($activity)
        ->type->toBe(ActivityType::DeadlineAdded)
        ->member_id->toBe($this->member->id)
        ->meta->toBe(['title' => 'Pay deposit'])
        ->and($activity->subject->is($event))->toBeTrue();
});

it('edits and deletes an event', function () {
    $other = Member::factory()->for($this->trip)->create();
    $event = Event::factory()->personal($this->member)->create(['starts_at' => '2027-06-01 12:00:00']);
    $edit = fn (Member $actor, array $data) => app(SaveEvent::class)
        ->handle($this->trip, $actor, ($this->data)($data), $event)
        ->fresh();

    $edited = $edit($other, ['type' => EventType::Personal, 'date' => '2028-06-12', 'time' => '09:30']);
    expect($edited->starts_at->toDateTimeString())->toBe('2028-06-12 08:30:00')
        ->and($edited->date->toDateString())->toBe('2028-06-12')
        ->and($edited->owner_member_id)->toBe($this->member->id);

    expect($edit($other, ['type' => EventType::Meeting]))
        ->starts_at->toBeNull()
        ->owner_member_id->toBeNull()
        ->and($edit($other, ['type' => EventType::Personal])->owner_member_id)->toBe($other->id)
        ->and($this->trip->activities()->count())->toBe(0);

    app(DeleteEvent::class)->handle($event);

    expect(Event::find($event->id))->toBeNull();
});
