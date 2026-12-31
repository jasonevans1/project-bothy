<?php

use App\Enums\ActivityType;
use App\Enums\EventType;
use App\Livewire\EventForm;
use App\Models\Event;
use App\Models\Idea;
use App\Models\Member;
use Livewire\Livewire;

beforeEach(function () {
    $this->organizer = Member::factory()->organizer()->create();
    $this->trip = $this->organizer->trip;
    $this->member = Member::factory()->for($this->trip)->create();
    $this->form = fn (Member $as, ?Event $event = null) => Livewire::actingAs($as->user)
        ->test(EventForm::class, ['trip' => $this->trip, 'event' => $event]);
});

test('AC6: organizers can create, edit and delete events of any type with a title, date, optional time, notes and idea', function () {
    $idea = Idea::factory()->for($this->trip)->create();

    foreach (EventType::cases() as $type) {
        ($this->form)($this->organizer)
            ->assertSet('type', 'deadline')
            ->assertSee($idea->title)
            ->set('type', $type->value)
            ->set('title', "A {$type->value}")
            ->set('date', '2028-06-15')
            ->set('time', '19:00')
            ->set('notes', 'Bring cash')
            ->set('ideaId', (string) $idea->id)
            ->assertSee($type === EventType::Trip ? 'In Europe/London time' : 'In America/Chicago time')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('trips.dates', $this->trip));

        $event = $this->trip->events()->where('title', "A {$type->value}")->sole();
        expect($event->type)->toBe($type)
            ->and($event->date->toDateString())->toBe('2028-06-15')
            ->and($event->starts_at->toDateTimeString())->toBe($type === EventType::Trip ? '2028-06-15 18:00:00' : '2028-06-16 00:00:00')
            ->and($event->notes)->toBe('Bring cash')
            ->and($event->idea_id)->toBe($idea->id);

        ($this->form)($this->organizer, $event)
            ->assertSet('type', $type->value)
            ->assertSet('title', "A {$type->value}")
            ->assertSet('date', '2028-06-15')
            ->assertSet('notes', 'Bring cash')
            ->assertSet('ideaId', (string) $idea->id)
            ->assertSee('Delete')
            ->set('title', 'Edited')
            ->set('time', '')
            ->set('notes', '')
            ->set('ideaId', '')
            ->call('save')
            ->assertHasNoErrors();

        expect($event->fresh())->title->toBe('Edited')
            ->starts_at->toBeNull()
            ->notes->toBeNull()
            ->idea_id->toBeNull();

        ($this->form)($this->organizer, $event->fresh())->call('delete')->assertRedirect(route('trips.dates', $this->trip));
        $this->assertModelMissing($event);
    }
});

test('AC7: members can create, edit and delete only their own personal events', function () {
    ($this->form)($this->member)
        ->assertSet('type', 'personal')
        ->assertDontSee('Deadline')
        ->set('title', 'Flight out')
        ->set('date', '2028-07-16')
        ->call('save')
        ->assertHasNoErrors();

    $mine = $this->trip->events()->where('title', 'Flight out')->sole();
    expect($mine->type)->toBe(EventType::Personal)->and($mine->owner_member_id)->toBe($this->member->id);

    ($this->form)($this->member, $mine)->set('title', 'Flight in')->call('save')->assertHasNoErrors();
    expect($mine->fresh()->title)->toBe('Flight in');

    ($this->form)($this->member, $mine)->call('delete')->assertRedirect(route('trips.dates', $this->trip));
    $this->assertModelMissing($mine);

    $theirs = Event::factory()->personal(Member::factory()->for($this->trip)->create())->create();
    $deadline = Event::factory()->for($this->trip)->create(['created_by' => $this->organizer->id]);

    ($this->form)($this->member, $theirs)->assertForbidden();
    ($this->form)($this->member, $deadline)->assertForbidden();
});

it('refuses a member creating a non-personal event or changing their event to another type', function () {
    ($this->form)($this->member)
        ->set('type', 'deadline')
        ->set('title', 'Sneaky')
        ->set('date', '2028-06-15')
        ->call('save')
        ->assertForbidden();

    $mine = Event::factory()->personal($this->member)->create();

    ($this->form)($this->member, $mine)->set('type', 'meeting')->call('save')->assertForbidden();

    $this->assertDatabaseCount('events', 1);
    expect($mine->fresh()->type)->toBe(EventType::Personal);
});

it("shows a timed event's time in the event's timezone when editing", function () {
    $this->trip->update(['starts_on' => '2028-07-17', 'ends_on' => '2028-07-26']);
    $event = Event::factory()->for($this->trip)->create([
        'created_by' => $this->organizer->id,
        'type' => EventType::Meeting,
        'date' => '2028-07-20',
        'starts_at' => '2028-07-20 08:30:00',
    ]);

    ($this->form)($this->organizer, $event)
        ->assertSet('time', '09:30')
        ->assertSee('In Europe/London time')
        ->set('date', '2028-06-15')
        ->assertSee('In America/Chicago time');
});

it('refuses to edit or delete a trip-date event that the settings page owns', function () {
    $event = Event::factory()->for($this->trip)->create(['created_by' => $this->organizer->id, 'type' => EventType::Trip]);
    $event->system_key = 'trip_start';
    $event->save();

    ($this->form)($this->organizer, $event)->assertForbidden();

    // The settings page can take an event over while the form is open.
    foreach (['save', 'delete'] as $action) {
        $event->system_key = null;
        $event->save();
        $form = ($this->form)($this->organizer, $event);
        $event->system_key = 'trip_start';
        $event->save();

        $form->call($action)->assertForbidden();
        $this->assertModelExists($event);
    }
});

it('rejects an idea from another trip or a deleted idea', function () {
    $elsewhere = Idea::factory()->create();
    $deleted = Idea::factory()->for($this->trip)->create();
    $linked = Event::factory()->for($this->trip)->create(['created_by' => $this->organizer->id, 'idea_id' => $deleted->id]);
    $deleted->delete();

    foreach ([$elsewhere, $deleted] as $idea) {
        ($this->form)($this->organizer)
            ->assertDontSee($idea->title)
            ->set('title', 'Sneaky')
            ->set('date', '2028-06-15')
            ->set('ideaId', (string) $idea->id)
            ->call('save')
            ->assertHasErrors('ideaId');
    }

    ($this->form)($this->organizer, $linked)->assertSet('ideaId', '')->call('save')->assertHasNoErrors();
    expect($linked->fresh()->idea_id)->toBeNull();
});

it('adds the deadline activity when an organizer creates a deadline through the form', function () {
    ($this->form)($this->organizer)
        ->set('title', 'Golf deposit due')
        ->set('date', '2028-06-15')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('activities', ['type' => ActivityType::DeadlineAdded->value, 'member_id' => $this->organizer->id]);
});

it('titles the page for a new or existing date, offers a way back and marks the optional fields', function () {
    $event = Event::factory()->for($this->trip)->create(['created_by' => $this->organizer->id]);

    ($this->form)($this->organizer)
        ->assertSeeInOrder(['New date', 'Title', 'Date', 'Time', 'Optional', 'Type', 'Linked idea', 'Optional', 'None', 'Notes', 'Optional', 'Shown under this date on the Dates page.', 'Save', 'Cancel'])
        ->assertSeeHtml('href="'.route('trips.dates', $this->trip).'"')
        ->assertDontSee('Delete');

    ($this->form)($this->organizer, $event)->assertSee('Edit date')->assertDontSee('New date');
});

it('explains the chosen type under the Type field', function () {
    $form = ($this->form)($this->organizer)->assertSee(EventType::Deadline->hint());

    foreach (EventType::cases() as $type) {
        $form->set('type', $type->value)->assertSee($type->hint());
    }

    $form->assertDontSee(EventType::Deadline->hint());
});
