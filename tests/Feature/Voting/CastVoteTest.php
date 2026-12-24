<?php

use App\Actions\CastVote;
use App\Actions\SaveVoteNote;
use App\Enums\VoteScore;
use App\Models\Idea;
use App\Models\Member;

beforeEach(function () {
    $this->member = Member::factory()->create();
    $this->idea = Idea::factory()->for($this->member->trip)->for($this->member, 'creator')->create();
});

test('it saves one vote per idea per member', function () {
    $other = Member::factory()->for($this->member->trip)->create();

    app(CastVote::class)->handle($this->idea, $this->member, VoteScore::Keen);
    app(CastVote::class)->handle($this->idea, $this->member, VoteScore::MustDo);
    app(CastVote::class)->handle($this->idea, $other, VoteScore::Skip);

    expect($this->idea->votes()->pluck('score', 'member_id')->all())
        ->toBe([$this->member->id => 3, $other->id => 0]);
});

test('it changes the score when a different score is cast and keeps the note', function () {
    $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 1, 'note' => 'Only if dry']);

    $vote = app(CastVote::class)->handle($this->idea, $this->member, VoteScore::MustDo);

    expect($vote->score)->toBe(3)
        ->and($this->idea->votes()->sole()->only('score', 'note'))->toBe(['score' => 3, 'note' => 'Only if dry']);
});

test('it clears the vote and its note when the current score is cast again', function () {
    $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 0, 'note' => 'Not for me']);

    $vote = app(CastVote::class)->handle($this->idea, $this->member, VoteScore::Skip);

    expect($vote)->toBeNull()
        ->and($this->idea->votes()->count())->toBe(0);
});

test('it saves, replaces and clears a note on an existing vote', function () {
    $vote = $this->idea->votes()->create(['member_id' => $this->member->id, 'score' => 2]);

    foreach (['  Only if dry  ' => 'Only if dry', 'Rain is fine' => 'Rain is fine', '   ' => null] as $note => $saved) {
        app(SaveVoteNote::class)->handle($this->idea, $this->member, $note);

        expect($vote->refresh()->note)->toBe($saved);
    }

    $vote->update(['note' => 'Old']);
    app(SaveVoteNote::class)->handle($this->idea, $this->member, null);

    expect($vote->refresh()->note)->toBeNull();
});

test('it ignores a note when the member has not voted', function () {
    $other = Member::factory()->for($this->member->trip)->create();
    $this->idea->votes()->create(['member_id' => $other->id, 'score' => 2, 'note' => 'Mine']);

    app(SaveVoteNote::class)->handle($this->idea, $this->member, 'Hello');

    expect($this->idea->votes()->pluck('note', 'member_id')->all())->toBe([$other->id => 'Mine']);
});
