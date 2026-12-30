<?php

use App\Actions\CastVote;
use App\Enums\VoteScore;
use App\Livewire\IdeasBoard;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
    $this->idea = Idea::factory()->for($this->trip)->for($this->member, 'creator')->create(['title' => 'Skye trip']);
    $this->board = fn () => Livewire::actingAs($this->member->user)->test(IdeasBoard::class, ['trip' => $this->trip]);
});

it('shows emoji-only vote buttons on phones with each label kept for screen readers', function () {
    ($this->board)()
        ->assertSeeHtml('aria-label="Keen"')
        ->assertDontSee('Keen</span>', false);
});

it('shows vote buttons on each card', function () {
    $other = Idea::factory()->for($this->trip)->for($this->member, 'creator')->create();
    IdeaVote::factory()->create(['idea_id' => $this->idea->id, 'member_id' => $this->member->id, 'score' => 2]);

    DB::enableQueryLog();
    $board = ($this->board)();
    $voteQueries = collect(DB::getQueryLog())->filter(fn (array $query) => preg_match('/^select \* from [`"]idea_votes[`"]/', $query['query']) === 1);

    $board->assertSeeHtml(['wire:key="score-0"', 'wire:click="vote(3)"']);
    expect(substr_count($board->html(), 'wire:name="vote-buttons"'))->toBe(2)
        ->and(substr_count($board->html(), 'aria-pressed="true"'))->toBe(1)
        // The board's eager load only: the buttons get their score from it.
        ->and($voteQueries)->toHaveCount(1);
});

it("updates the card's group score and my vote after a vote without a reload", function () {
    $board = ($this->board)()->assertSeeVisible('Group score 0')->assertDontSeeHtml('aria-pressed="true"');

    app(CastVote::class)->handle($this->idea, $this->member, VoteScore::MustDo);

    $board->dispatch('vote-cast', ideaId: $this->idea->id)
        ->assertSeeVisible('Group score 3');
});

it('marks my vote on its button, named for screen readers', function () {
    IdeaVote::factory()->create(['idea_id' => $this->idea->id, 'member_id' => $this->member->id, 'score' => 0]);

    ($this->board)()->assertSeeHtml('aria-pressed="true" aria-label="Skip it"');
});

it('drops a just-voted idea from the not-voted filter', function () {
    $board = ($this->board)()->set('filter', 'not-voted')->assertSee('Skye trip');

    app(CastVote::class)->handle($this->idea, $this->member, VoteScore::Keen);

    $board->dispatch('vote-cast', ideaId: $this->idea->id)->assertDontSee('Skye trip');
});

it('explains how votes turn into points', function () {
    ($this->board)()->assertSeeVisible(
        "The group score is everyone's points added up.",
        '👎 Skip it: 0 🤷 Happy to go along: 1 👍 Keen: 2 ⭐ Must do: 3',
    );
});
