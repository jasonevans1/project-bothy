<?php

use App\Actions\ToggleTodo;
use App\Livewire\TodoList;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Todo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    // Evening of 1 June in Chicago (the planning timezone), already 2 June in UTC.
    $this->travelTo(CarbonImmutable::parse('2028-06-01 20:00', 'America/Chicago'));

    $this->member = Member::factory()->create();
    $this->trip = $this->member->trip;
    $this->todo = fn (array $attributes = []) => Todo::factory()->for($this->trip)
        ->create(['created_by' => $this->member->id, ...$attributes]);
    $this->list = fn () => Livewire::actingAs($this->member->user)->test(TodoList::class, ['trip' => $this->trip]);
});

test('AC4: the list filters by Mine, All open and Done, sorts open to-dos by due date with no date last and highlights overdue ones', function () {
    $mine = ['assignee_id' => $this->member->id];
    ($this->todo)(['title' => 'Undated', ...$mine]);
    ($this->todo)(['title' => 'Due today', 'due_on' => '2028-06-01', ...$mine]);
    ($this->todo)(['title' => 'Late', 'due_on' => '2028-05-31', ...$mine]);
    ($this->todo)(['title' => 'Someone elses', 'due_on' => '2028-06-10']);
    ($this->todo)(['title' => 'Finished earlier', 'due_on' => '2028-05-01', ...$mine])
        ->forceFill(['done_at' => now()->subDays(2)])->save();
    ($this->todo)(['title' => 'Finished later'])->forceFill(['done_at' => now()->subDay()])->save();

    ($this->list)()
        ->assertSeeInOrder(['Late', 'Overdue', 'Due today', 'Someone elses', 'Undated'])
        ->assertDontSee('Finished')
        ->assertSeeHtmlInOrder(['Overdue', 'Due today'])
        ->tap(fn ($list) => expect(substr_count($list->html(), 'Overdue'))->toBe(1))
        ->set('filter', 'mine')
        ->assertSeeInOrder(['Late', 'Due today', 'Undated'])
        ->assertDontSee('Someone elses')
        ->assertDontSee('Finished')
        ->set('filter', 'done')
        ->assertSeeInOrder(['Finished later', 'Finished earlier'])
        ->assertDontSee('Undated')
        ->assertDontSee('Overdue');
});

it('toggles a to-do done and not done from the list', function () {
    $todo = ($this->todo)(['title' => 'Book the ferry']);

    $list = ($this->list)()->assertSee('Mark done')->call('toggle', $todo->id, true);

    expect($todo->fresh()->done_by)->toBe($this->member->id);

    $list->set('filter', 'done')->assertSee('Mark not done')->call('toggle', $todo->id, false);

    expect($todo->fresh()->done_at)->toBeNull();
});

it('saves the toggle on change, so a tap anywhere in its 44px label counts', function () {
    $todo = ($this->todo)(['title' => 'Book the ferry']);

    // The label passes taps to Flux's checkbox as a change, not a click.
    ($this->list)()
        ->assertSeeHtml('wire:change="toggle('.$todo->id.', true)"')
        ->assertDontSeeHtml('wire:click="toggle(');
});

it("refuses to toggle another trip's to-do", function () {
    $other = Todo::factory()->create();

    ($this->list)()->call('toggle', $other->id, true)->assertNotFound();

    expect($other->fresh()->done_at)->toBeNull();
});

it('shows the assignee, due date, linked idea and who completed it', function () {
    $owen = Member::factory()->for($this->trip)->for(User::factory()->state(['name' => 'Owen']))->create();
    $idea = Idea::factory()->for($this->trip)->create(['title' => 'Isle of Skye']);
    $todo = ($this->todo)(['title' => 'Book the ferry', 'assignee_id' => $owen->id, 'due_on' => '2028-06-10', 'idea_id' => $idea->id]);
    ($this->todo)(['title' => 'Pack']);

    ($this->list)()
        ->assertSeeInOrder(['Book the ferry', 'Owen', '10 Jun', 'Isle of Skye', 'Pack', 'Unassigned'])
        ->assertSeeHtml(route('trips.todos.edit', [$this->trip, $todo]))
        ->assertSeeHtml(route('trips.ideas.show', [$this->trip, $idea]));

    app(ToggleTodo::class)->handle($todo, $owen, true);
    $owen->delete();

    // 2 June in UTC, still 1 June in the current timezone.
    ($this->list)()->set('filter', 'done')->assertSee('Done by Owen on 1 Jun');
});

it('falls back to All open for an unknown filter', function () {
    ($this->todo)(['title' => 'Still open']);
    ($this->todo)(['title' => 'Finished'])->forceFill(['done_at' => now()])->save();

    Livewire::withQueryParams(['filter' => 'nonsense'])->actingAs($this->member->user)
        ->test(TodoList::class, ['trip' => $this->trip])
        ->assertSet('filter', 'open')
        ->assertSee('Still open')
        ->assertDontSee('Finished');
});

it('shows a to-do whose linked idea was deleted without the idea', function () {
    $idea = Idea::factory()->for($this->trip)->create(['title' => 'Isle of Skye']);
    ($this->todo)(['title' => 'Book the ferry', 'idea_id' => $idea->id]);
    $idea->delete();

    ($this->list)()
        ->assertSee('Book the ferry')
        ->assertDontSee('Isle of Skye')
        ->assertDontSeeHtml(route('trips.ideas.show', [$this->trip, $idea]));
});
