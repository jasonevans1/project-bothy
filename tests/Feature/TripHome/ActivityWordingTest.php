<?php

use App\Enums\IdeaStatus;
use App\Models\Activity;
use App\Models\Idea;
use App\Models\Member;
use App\Models\User;

it('words an idea added entry from its saved title', function () {
    $member = Member::factory()->for(User::factory()->state(['name' => 'Owen']))->create();

    $activity = Activity::factory()->for($member->trip)->for($member)->ideaAdded('Old Course tee time')->create();

    expect($activity->summary())->toBe('Owen added Old Course tee time');
});

it('words an idea status change with the new status', function () {
    $member = Member::factory()->for(User::factory()->state(['name' => 'Owen']))->create();

    $activity = Activity::factory()->for($member->trip)->for($member)->ideaStatusChanged('Old Course tee time', IdeaStatus::Planned)->create();

    expect($activity->summary())->toBe('Owen moved Old Course tee time to planned');
});

it('words member joined, todo completed and deadline added entries', function () {
    $member = Member::factory()->for(User::factory()->state(['name' => 'Owen']))->create();
    $make = fn () => Activity::factory()->for($member->trip)->for($member);

    expect($make()->memberJoined()->create()->summary())->toBe('Owen joined the trip')
        ->and($make()->todoCompleted('Book car')->create()->summary())->toBe('Owen completed Book car')
        ->and($make()->deadlineAdded('Pay deposit')->create()->summary())->toBe('Owen added the deadline Pay deposit');
});

it('still names a removed member and a deleted idea', function () {
    $member = Member::factory()->for(User::factory()->state(['name' => 'Owen']))->create();
    $idea = Idea::factory()->for($member->trip)->create(['title' => 'Distillery tour']);
    $activity = Activity::factory()->for($member->trip)->for($member)->ideaAdded('Distillery tour')->create();

    $idea->delete();
    $member->delete();

    expect($activity->fresh()->summary())->toBe('Owen added Distillery tour');
});

it('falls back to Someone when the actor is missing', function () {
    $activity = Activity::factory()->memberJoined()->make(['member_id' => null]);

    expect($activity->summary())->toBe('Someone joined the trip');
});
