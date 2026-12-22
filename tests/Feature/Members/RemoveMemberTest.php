<?php

use App\Actions\RemoveMember;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Todo;

it('soft-deletes the member and keeps their ideas, comments and votes', function () {
    $member = Member::factory()->create();
    $idea = Idea::factory()->for($member->trip)->create(['created_by' => $member->id]);
    $comment = Comment::factory()->create(['idea_id' => $idea->id, 'member_id' => $member->id]);
    $vote = IdeaVote::factory()->create(['idea_id' => $idea->id, 'member_id' => $member->id]);

    app(RemoveMember::class)->handle($member);

    expect(Member::find($member->id))->toBeNull()
        ->and(Member::withTrashed()->find($member->id)->trashed())->toBeTrue()
        ->and($idea->fresh())->not->toBeNull()
        ->and($comment->fresh())->not->toBeNull()
        ->and($vote->fresh())->not->toBeNull();
});

it('unassigns their open to-dos but not completed ones', function () {
    $member = Member::factory()->create();
    $open = Todo::factory()->for($member->trip)->create(['assignee_id' => $member->id]);
    $done = Todo::factory()->for($member->trip)->create(['assignee_id' => $member->id, 'done_at' => now()]);

    app(RemoveMember::class)->handle($member);

    expect($open->fresh()->assignee_id)->toBeNull()
        ->and($done->fresh()->assignee_id)->toBe($member->id);
});

it("leaves other members' to-dos alone", function () {
    $member = Member::factory()->create();
    $other = Member::factory()->for($member->trip)->create();
    $todo = Todo::factory()->for($member->trip)->create(['assignee_id' => $other->id]);

    app(RemoveMember::class)->handle($member);

    expect($todo->fresh()->assignee_id)->toBe($other->id);
});

it('keeps the membership of other trips', function () {
    $member = Member::factory()->create();
    $elsewhere = Member::factory()->create(['user_id' => $member->user_id]);

    app(RemoveMember::class)->handle($member);

    expect($elsewhere->fresh())->not->toBeNull()
        ->and($member->user->memberIn($elsewhere->trip_id))->not->toBeNull();
});
