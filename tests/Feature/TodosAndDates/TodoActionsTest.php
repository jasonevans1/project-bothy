<?php

use App\Actions\DeleteTodo;
use App\Actions\SaveTodo;
use App\Actions\ToggleTodo;
use App\Enums\ActivityType;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Todo;

beforeEach(function () {
    $this->member = Member::factory()->create();
});

it('does nothing when the to-do is already in the requested state', function () {
    $other = Member::factory()->for($this->member->trip)->create();
    $open = Todo::factory()->for($this->member->trip)->create();
    $done = Todo::factory()->for($this->member->trip)->create();
    $done->done_at = now()->subDay()->startOfSecond();
    $done->done_by = $other->id;
    $done->save();

    app(ToggleTodo::class)->handle($open, $this->member, false);
    app(ToggleTodo::class)->handle($done, $this->member, true);

    expect($open->fresh()->done_at)->toBeNull()
        ->and($done->fresh()->done_by)->toBe($other->id)
        ->and($done->fresh()->done_at->equalTo($done->done_at))->toBeTrue()
        ->and($this->member->trip->activities()->count())->toBe(0);
});

it('creates a to-do with a title, notes, assignee, due date and idea', function () {
    $assignee = Member::factory()->for($this->member->trip)->create();
    $idea = Idea::factory()->for($this->member->trip)->create();

    $todo = app(SaveTodo::class)->handle($this->member->trip, $this->member, [
        'title' => 'Book the ferry',
        'notes' => 'Calmac',
        'assignee_id' => $assignee->id,
        'due_on' => '2028-06-10',
        'idea_id' => $idea->id,
    ])->fresh();

    expect($todo->title)->toBe('Book the ferry')
        ->and($todo->notes)->toBe('Calmac')
        ->and($todo->assignee_id)->toBe($assignee->id)
        ->and($todo->due_on->toDateString())->toBe('2028-06-10')
        ->and($todo->idea_id)->toBe($idea->id)
        ->and($todo->trip_id)->toBe($this->member->trip_id)
        ->and($todo->created_by)->toBe($this->member->id);
});

it('edits a to-do without changing who created it', function () {
    $editor = Member::factory()->for($this->member->trip)->create();
    $todo = Todo::factory()->for($this->member->trip)->create(['created_by' => $this->member->id, 'notes' => 'Old', 'due_on' => '2028-06-10']);

    app(SaveTodo::class)->handle($this->member->trip, $editor, [
        'title' => 'New title',
        'notes' => null,
        'assignee_id' => $editor->id,
        'due_on' => null,
        'idea_id' => null,
    ], $todo);

    expect($this->member->trip->todos()->count())->toBe(1)
        ->and($todo->fresh()->title)->toBe('New title')
        ->and($todo->fresh()->notes)->toBeNull()
        ->and($todo->fresh()->due_on)->toBeNull()
        ->and($todo->fresh()->assignee_id)->toBe($editor->id)
        ->and($todo->fresh()->created_by)->toBe($this->member->id);
});

test('AC2: marking a to-do done records who did it and when and adds an activity entry', function () {
    $this->freezeSecond();
    $todo = Todo::factory()->for($this->member->trip)->create(['title' => 'Book the ferry']);

    app(ToggleTodo::class)->handle($todo, $this->member, true);

    $activity = $this->member->trip->activities()->sole();

    expect($todo->fresh()->done_by)->toBe($this->member->id)
        ->and($todo->fresh()->done_at->equalTo(now()))->toBeTrue()
        ->and($activity->type)->toBe(ActivityType::TodoCompleted)
        ->and($activity->member_id)->toBe($this->member->id)
        ->and($activity->meta)->toBe(['title' => 'Book the ferry'])
        ->and($activity->subject?->is($todo))->toBeTrue();
});

it('clears done and removes the completed activity when marked not done', function () {
    [$todo, $other] = Todo::factory()->count(2)->for($this->member->trip)->create();
    app(ToggleTodo::class)->handle($todo, $this->member, true);
    app(ToggleTodo::class)->handle($other, $this->member, true);

    app(ToggleTodo::class)->handle($todo, $this->member, false);

    expect($todo->fresh()->done_at)->toBeNull()
        ->and($todo->fresh()->done_by)->toBeNull()
        ->and($this->member->trip->activities()->sole()->subject?->is($other))->toBeTrue();
});

it('deletes a to-do and keeps earlier feed entries readable', function () {
    $todo = Todo::factory()->for($this->member->trip)->create(['title' => 'Book the ferry']);
    app(ToggleTodo::class)->handle($todo, $this->member, true);

    app(DeleteTodo::class)->handle($todo);

    expect($todo->fresh())->toBeNull()
        ->and($this->member->trip->activities()->sole()->summary())
        ->toBe("{$this->member->user->name} completed Book the ferry");
});
