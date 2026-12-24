<?php

use App\Livewire\IdeaDetail;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Todo;
use Livewire\Livewire;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->idea = Idea::factory()->for($this->member->trip)->create();
    $this->detail = fn () => Livewire::actingAs($this->member->user)
        ->test(IdeaDetail::class, ['trip' => $this->member->trip, 'idea' => $this->idea]);
});

test('AC5: a to-do linked to an idea shows on that idea\'s detail page', function () {
    $assignee = Member::factory()->for($this->member->trip)->create();
    $todos = Todo::factory()->for($this->member->trip);
    $mine = $todos->create(['idea_id' => $this->idea->id, 'title' => 'Book the ferry', 'created_by' => $this->member->id, 'due_on' => '2028-06-10']);
    $theirs = $todos->create(['idea_id' => $this->idea->id, 'title' => 'Pack boots']);
    $theirs->assignee_id = $assignee->id;
    $theirs->done_at = now();
    $theirs->save();

    ($this->detail)()
        ->assertSeeInOrder(['Book the ferry', 'Unassigned', '10 Jun 2028', 'Pack boots', $assignee->user->name, 'Done'])
        ->assertSee(route('trips.todos.edit', [$this->member->trip, $mine]))
        ->assertDontSee(route('trips.todos.edit', [$this->member->trip, $theirs]));
});

it('shows an Add to-do link that fills in this idea', function () {
    ($this->detail)()
        ->assertSee('Add to-do')
        ->assertSee(route('trips.todos.create', [$this->member->trip, 'idea' => $this->idea->id]));
});

it('does not show to-dos linked to other ideas', function () {
    $other = Idea::factory()->for($this->member->trip)->create();
    Todo::factory()->for($this->member->trip)->create(['idea_id' => $other->id, 'title' => 'Hire clubs']);
    Todo::factory()->for($this->member->trip)->create(['title' => 'Renew passport']);

    ($this->detail)()->assertDontSee('Hire clubs')->assertDontSee('Renew passport');
});

test('AC14: the decided time includes its timezone abbreviation', function () {
    $this->idea->decided_by = $this->member->id;
    $this->idea->decided_at = '2028-02-19 18:05:00';
    $this->idea->save();

    ($this->detail)()->assertSee('19 Feb 2028, 12:05 PM CST');
});
