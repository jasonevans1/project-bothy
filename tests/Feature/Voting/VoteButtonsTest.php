<?php

use App\Enums\IdeaStatus;
use App\Livewire\VoteButtons;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->trip = $this->member->trip;
    $this->idea = Idea::factory()->for($this->trip)->for($this->member, 'creator')->create();
    $this->buttons = fn (array $params = []) => Livewire::actingAs($this->member->user)
        ->test(VoteButtons::class, ['trip' => $this->trip, 'idea' => $this->idea, ...$params]);
});

test('AC1: tapping a score saves my vote and tells the page to refresh', function () {
    ($this->buttons)()
        ->call('vote', 2)
        ->assertSet('score', 2)
        ->assertDispatched('vote-cast', ideaId: $this->idea->id);

    expect($this->idea->votes()->sole()->only('member_id', 'score'))
        ->toBe(['member_id' => $this->member->id, 'score' => 2]);
});

test('AC2: tapping a different score changes my vote and tapping my current score clears it with its note', function () {
    $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 1, 'note' => 'Only if dry']);

    $buttons = ($this->buttons)(['score' => 1, 'note' => 'Only if dry'])
        ->call('vote', 3)
        ->assertSet('score', 3)
        ->assertSet('note', 'Only if dry');

    expect($this->idea->votes()->sole()->score)->toBe(3);

    $buttons->call('vote', 3)->assertSet('score', null)->assertSet('note', '')->assertDispatched('vote-cast');

    expect($this->idea->votes()->count())->toBe(0);
});

test('AC3: I can add a note of up to 140 characters to my vote', function () {
    $vote = $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 2]);

    $buttons = ($this->buttons)(['score' => 2, 'withNote' => true])
        ->assertSeeHtml('maxlength="140"')
        ->set('note', str_repeat('a', 140))
        ->call('saveNote')
        ->assertHasNoErrors()
        ->assertDispatched('vote-cast', ideaId: $this->idea->id);

    expect($vote->refresh()->note)->toBe(str_repeat('a', 140));

    $buttons->set('note', str_repeat('b', 141))->call('saveNote')->assertHasErrors(['note' => 'max']);

    expect($vote->refresh()->note)->toBe(str_repeat('a', 140));
});

test('AC4: voting on a passed idea or another trip\'s idea is forbidden', function () {
    $passed = Idea::factory()->for($this->trip)->for($this->member, 'creator')->create(['status' => IdeaStatus::Passed]);
    ($this->buttons)(['idea' => $passed])->call('vote', 2)->assertForbidden();
    ($this->buttons)(['idea' => $passed])->call('saveNote')->assertForbidden();

    $theirs = Idea::factory()->create();
    ($this->buttons)(['trip' => $theirs->trip, 'idea' => $theirs])->call('vote', 2)->assertForbidden();
    ($this->buttons)(['trip' => $theirs->trip, 'idea' => $theirs])->call('saveNote')->assertForbidden();

    Member::factory()->for($theirs->trip)->for($this->member->user)->create();
    ($this->buttons)(['idea' => $theirs])->call('vote', 2)->assertNotFound();
    ($this->buttons)(['idea' => $theirs])->call('saveNote')->assertNotFound();

    $this->idea->delete();
    ($this->buttons)()->call('vote', 2)->assertNotFound();
    ($this->buttons)()->call('saveNote')->assertNotFound();

    expect(IdeaVote::count())->toBe(0);
});

test('it marks my current score as pressed and disables the buttons on a passed idea', function () {
    $html = ($this->buttons)(['score' => 2])->assertDontSee('Voting is closed')->html();

    expect(substr_count($html, 'aria-pressed="true"'))->toBe(1)
        ->and(substr_count($html, 'aria-pressed="false"'))->toBe(3)
        ->and($html)->toMatch('/wire:click="vote\(2\)"[^>]*aria-pressed="true"/')
        ->and($html)->not->toMatch('/<button[^>]*\sdisabled[\s=>]/');

    $this->idea->status = IdeaStatus::Passed;
    $this->idea->save();

    $html = ($this->buttons)(['score' => 2, 'withNote' => true])
        ->assertSee(['Voting is closed', 'Skip it', 'Must do'])
        ->assertDontSeeHtml('<form')
        ->html();

    expect(preg_match_all('/<button[^>]*\sdisabled[\s=>]/', $html))->toBe(4);
});

test('it shows only the emoji on phones when compact, with the label as the accessible name', function () {
    ($this->buttons)()->assertDontSeeHtml('hidden sm:inline')->assertDontSeeHtml('aria-label="Must do"');

    ($this->buttons)(['compact' => true])->assertSeeHtml('hidden sm:inline')->assertSeeHtml('aria-label="Must do"');
});

test('it rejects scores outside 0 to 3', function () {
    ($this->buttons)()->call('vote', 4)->assertStatus(422);
    ($this->buttons)()->call('vote', -1)->assertStatus(422);

    expect(IdeaVote::count())->toBe(0);
});

test('it forbids voting after the member is removed from the trip', function () {
    $buttons = ($this->buttons)();

    $this->member->delete();

    $buttons->call('vote', 2)->assertForbidden();
    ($this->buttons)()->call('saveNote')->assertForbidden();

    expect(IdeaVote::count())->toBe(0);
});

test('it empties the note field when my vote is cleared', function () {
    $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 2, 'note' => 'Only if dry']);

    ($this->buttons)(['score' => 2, 'note' => 'Only if dry', 'withNote' => true])
        ->assertSeeHtml('wire:model="note"')
        ->call('vote', 2)
        ->assertSet('note', '')
        ->assertDontSeeHtml('wire:model="note"');
});

test('it renders without running any queries when given my score', function () {
    $this->actingAs($this->member->user);
    $params = ['trip' => $this->trip, 'idea' => $this->idea->withoutRelations(), 'score' => 2, 'note' => 'Hi', 'withNote' => true];
    DB::enableQueryLog();

    Livewire::test(VoteButtons::class, $params)->assertSee('Must do');

    expect(DB::getQueryLog())->toBe([]);
});
