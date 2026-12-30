<?php

use App\Actions\CastVote;
use App\Enums\IdeaStatus;
use App\Enums\VoteScore;
use App\Livewire\IdeaDetail;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->organizer = Member::factory()->organizer()->for($this->trip)->create();
    $this->priya = Member::factory()->for($this->trip)->create();
    $this->owen = Member::factory()->for($this->trip)->create();
    $this->organizer->user->update(['name' => 'Alex']);
    $this->priya->user->update(['name' => 'Priya']);
    $this->owen->user->update(['name' => 'Owen']);
    $this->idea = Idea::factory()->for($this->trip)->for($this->organizer, 'creator')->create();
    $this->vote = fn (Member $member, int $score) => IdeaVote::factory()->for($this->idea)->for($member)->create(['score' => $score]);
    $this->detail = fn (Member $member) => Livewire::actingAs($member->user)
        ->test(IdeaDetail::class, ['trip' => $this->trip, 'idea' => $this->idea]);
});

it('shows the vote buttons with a note field on the detail page', function () {
    ($this->vote)($this->priya, 2);

    ($this->detail)($this->priya)
        ->assertSeeHtml('wire:click="vote(3)"')
        ->assertSeeHtml('wire:model="note"');
});

it('shows the group score, votes in and consensus, leaving out removed members', function () {
    ($this->vote)($this->organizer, 3);
    ($this->vote)($this->priya, 2);

    ($this->detail)($this->priya)
        ->assertSeeVisible('Group score 5')
        ->assertSee('2 of 3 voted')
        ->assertDontSee('Consensus');

    // Owen's skip stops counting once he is removed.
    ($this->vote)($this->owen, 0);
    ($this->detail)($this->priya)->assertSee('3 of 3 voted')->assertDontSee('Consensus');
    $this->owen->delete();

    ($this->detail)($this->priya)
        ->assertSeeVisible('Group score 5')
        ->assertSee('2 of 2 voted')
        ->assertSee('Consensus');

    $this->idea->forceFill(['status' => IdeaStatus::Passed])->save();
    ($this->detail)($this->priya)->assertDontSee('Consensus');
});

it('shows the suggested mode and, for a split idea, who is interested', function () {
    $sam = Member::factory()->for($this->trip)->create();
    ($this->vote)($this->organizer, 3);
    ($this->detail)($this->priya)->assertSeeVisible('Suggested: Undecided', 'Alex is interested.');

    ($this->vote)($this->priya, 2);
    ($this->vote)($this->owen, 0);
    ($this->vote)($sam, 1);
    ($this->detail)($this->priya)->assertSeeVisible('Suggested: Split', 'Alex and Priya are interested. '.$sam->user->name.' is happy to go along. Owen would skip it.');

    $this->idea->votes()->where('member_id', $this->owen->id)->update(['score' => 2]);
    ($this->detail)($this->priya)->assertSeeVisible('Suggested: Together', 'Alex, Priya and Owen are interested.');

    $this->idea->forceFill(['status' => IdeaStatus::Passed])->save();
    ($this->detail)($this->priya)->assertDontSee('Suggested:');
});

it('refreshes the group score after a vote without a reload', function () {
    $page = ($this->detail)($this->priya)->assertSeeVisible('No votes yet.', 'Group score 0 of 9');

    (new CastVote)->handle($this->idea, $this->priya, VoteScore::MustDo);

    $page->dispatch('vote-cast', ideaId: $this->idea->id)
        ->assertSeeVisible('Group score 3')
        ->assertSee('1 of 3 voted');
});

it('shows each vote with its label and emoji', function () {
    ($this->vote)($this->owen, 0);

    ($this->detail)($this->priya)->assertSeeVisible('Owen 👎 Skip it 0');
});

it('keys the vote buttons by status so passing the idea on this page disables them', function () {
    ($this->detail)($this->organizer)
        ->assertDontSee('Voting is closed')
        ->set('status', 'passed')
        ->call('changeStatus')
        ->assertSee('Voting is closed');
});

it('keys the comments, so a half-written one survives a vote refreshing the page', function () {
    // Livewire's automatic key is stable here but not in a browser, so check for the explicit one.
    expect(($this->detail)($this->priya)->snapshot['memo']['children'])->toHaveKey('comments-'.$this->idea->id);
});
