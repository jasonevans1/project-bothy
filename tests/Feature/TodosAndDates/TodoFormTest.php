<?php

use App\Livewire\TodoForm;
use App\Models\Idea;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use Livewire\Livewire;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->trip = $this->member->trip;
    $this->form = fn (Member $as, ?Todo $todo = null) => Livewire::actingAs($as->user)
        ->test(TodoForm::class, ['trip' => $this->trip, 'todo' => $todo]);
});

test('AC1: any member can create a to-do with a title, notes, assignee or unassigned, and due date', function () {
    $assignee = Member::factory()->for($this->trip)->create();

    ($this->form)($this->member)
        ->assertSee('Unassigned')
        ->assertSee($assignee->user->name)
        ->set('title', 'Book the ferry')
        ->set('notes', 'Calmac')
        ->set('assigneeId', (string) $assignee->id)
        ->set('dueOn', '2028-06-10')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('trips.todos', $this->trip));

    ($this->form)($this->member)->set('title', 'Pack')->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('todos', ['title' => 'Book the ferry', 'notes' => 'Calmac', 'assignee_id' => $assignee->id, 'created_by' => $this->member->id]);
    expect($this->trip->todos()->where('title', 'Book the ferry')->sole()->due_on->toDateString())->toBe('2028-06-10');
    $this->assertDatabaseHas('todos', ['title' => 'Pack', 'notes' => null, 'assignee_id' => null, 'due_on' => null, 'idea_id' => null]);
});

test('AC3: the creator, the assignee and organizers can edit or delete a to-do, and others cannot', function () {
    $assignee = Member::factory()->for($this->trip)->create();
    $organizer = Member::factory()->organizer()->for($this->trip)->create();
    $other = Member::factory()->for($this->trip)->create();
    $make = fn () => Todo::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'assignee_id' => $assignee->id]);

    foreach ([$this->member, $assignee, $organizer] as $who) {
        $todo = $make();

        ($this->form)($who, $todo)
            ->assertSet('title', $todo->title)
            ->assertSet('assigneeId', (string) $assignee->id)
            ->assertSee('Delete')
            ->set('title', 'Edited')
            ->call('save')
            ->assertHasNoErrors();
        expect($todo->fresh()->title)->toBe('Edited')
            ->and($todo->fresh()->created_by)->toBe($this->member->id);

        ($this->form)($who, $todo)->call('delete')->assertRedirect(route('trips.todos', $this->trip));
        $this->assertModelMissing($todo);
    }

    ($this->form)($other, $make())->assertForbidden();
    ($this->form)($this->member)->assertDontSee('Delete');

    // Rights can be lost between opening the page and pressing a button.
    foreach (['save', 'delete'] as $action) {
        $todo = $make();
        $form = ($this->form)($assignee, $todo);
        $todo->update(['assignee_id' => null]);
        $form->call($action)->assertForbidden();
        $this->assertModelExists($todo);
    }
});

it('requires a title', function () {
    ($this->form)($this->member)->call('save')->assertHasErrors(['title' => 'required']);

    $this->assertDatabaseCount('todos', 0);
});

it('rejects an assignee or idea from another trip', function () {
    $stranger = Member::factory()->create();
    $idea = Idea::factory()->for($stranger->trip)->create();

    ($this->form)($this->member)
        ->set('title', 'Sneaky')
        ->set('assigneeId', (string) $stranger->id)
        ->set('ideaId', (string) $idea->id)
        ->call('save')
        ->assertHasErrors(['assigneeId', 'ideaId']);

    $this->assertDatabaseCount('todos', 0);
});

it('prefills the idea from the link on the idea page', function () {
    $idea = Idea::factory()->for($this->trip)->create();
    $elsewhere = Idea::factory()->create();
    $open = fn (int $id) => Livewire::withQueryParams(['idea' => $id])
        ->actingAs($this->member->user)
        ->test(TodoForm::class, ['trip' => $this->trip]);

    $open($idea->id)->assertSet('ideaId', (string) $idea->id)->assertSee($idea->title);
    $open($elsewhere->id)->assertSet('ideaId', '')->assertDontSee($elsewhere->title);
});

it('does not offer removed members as assignees', function () {
    $gone = Member::factory()->for($this->trip)->create();
    $gone->delete();

    ($this->form)($this->member)
        ->assertDontSee($gone->user->name)
        ->set('title', 'Sneaky')
        ->set('assigneeId', (string) $gone->id)
        ->call('save')
        ->assertHasErrors('assigneeId');
});

it('saves a to-do still assigned to a removed member without changing the assignee', function () {
    $gone = Member::factory()->for($this->trip)->create();
    $todo = Todo::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'assignee_id' => $gone->id]);
    $gone->delete();

    ($this->form)($this->member, $todo)
        ->assertSee($gone->user->name)
        ->set('title', 'Edited')
        ->call('save')
        ->assertHasNoErrors();

    expect($todo->fresh()->title)->toBe('Edited')
        ->and($todo->fresh()->assignee_id)->toBe($gone->id);
});

it('does not offer or accept a deleted idea', function () {
    $kept = Idea::factory()->for($this->trip)->create();
    $deleted = Idea::factory()->for($this->trip)->create();
    $onKept = Todo::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'idea_id' => $kept->id]);
    $onDeleted = Todo::factory()->for($this->trip)->create(['created_by' => $this->member->id, 'idea_id' => $deleted->id]);
    $deleted->delete();

    ($this->form)($this->member, $onKept)->assertSet('ideaId', (string) $kept->id)->assertDontSee($deleted->title);
    ($this->form)($this->member, $onDeleted)->assertSet('ideaId', '')->call('save')->assertHasNoErrors();
    expect($onDeleted->fresh()->idea_id)->toBeNull();

    ($this->form)($this->member)
        ->set('title', 'Sneaky')
        ->set('ideaId', (string) $deleted->id)
        ->call('save')
        ->assertHasErrors('ideaId');
});

it('links a to-do to a planning item of the same trip', function () {
    $block = StatusBlock::factory()->for($this->trip)->create(['title' => 'Flights']);

    ($this->form)($this->member)->assertSee('Flights')->set('title', 'Compare fares')
        ->set('blockId', (string) StatusBlock::factory()->create()->id)->call('save')->assertHasErrors('blockId')
        ->set('blockId', (string) $block->id)->call('save')->assertHasNoErrors();

    $todo = $this->trip->todos()->sole();
    expect($todo->status_block_id)->toBe($block->id);
    ($this->form)($this->member, $todo)->assertSet('blockId', (string) $block->id);
});
