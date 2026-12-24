<?php

use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Support\IdeaScore;

test('AC6: votes in counts members who voted out of the active members, and forIdea leaves out removed members and their votes', function () {
    $trip = Trip::factory()->create();
    [$first, $second, $third, $removed] = Member::factory()->count(4)->for($trip)->create()->all();
    $idea = Idea::factory()->for($trip)->for($first, 'creator')->create();

    IdeaVote::factory()->for($idea)->for($first)->create(['score' => 3]);
    IdeaVote::factory()->for($idea)->for($second)->create(['score' => 0]);
    IdeaVote::factory()->for($idea)->for($removed)->create(['score' => 2]);
    $removed->delete();

    $score = IdeaScore::forIdea($idea, $trip->members()->count());

    expect($score->votesIn())->toBe(2)
        ->and($score->members())->toBe(3)
        ->and($score->groupScore())->toBe(3);
});
