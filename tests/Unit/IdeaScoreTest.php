<?php

use App\Enums\SuggestedMode;
use App\Enums\VoteScore;
use App\Support\IdeaScore;

test('AC5: the group score is the sum of the votes', function () {
    expect((new IdeaScore([1 => 3, 2 => 2, 3 => 0, 4 => 1], 5))->groupScore())->toBe(6)
        ->and((new IdeaScore([], 5))->groupScore())->toBe(0)
        ->and((new IdeaScore([], 5))->maxScore())->toBe(15);
});

test('AC7: consensus needs every member to have voted and nobody to have scored 0', function () {
    expect((new IdeaScore([1 => 1, 2 => 2, 3 => 3], 3))->hasConsensus())->toBeTrue()
        ->and((new IdeaScore([1 => 3, 2 => 3], 3))->hasConsensus())->toBeFalse()
        ->and((new IdeaScore([1 => 3, 2 => 3, 3 => 0], 3))->hasConsensus())->toBeFalse();
});

test('AC8: the suggested mode is undecided until all votes are in, then together, split or undecided', function (array $votes, int $members, SuggestedMode $mode) {
    $scores = $votes === [] ? [] : array_combine(range(1, count($votes)), $votes);

    expect((new IdeaScore($scores, $members))->mode())->toBe($mode);
})->with([
    '5 members, 5 keen' => [[3, 2, 2, 3, 2], 5, SuggestedMode::Together],
    '5 members, 4 keen and a 0' => [[3, 3, 2, 2, 0], 5, SuggestedMode::Together],
    '5 members, 3 keen and a 0' => [[3, 3, 2, 1, 0], 5, SuggestedMode::Split],
    '5 members, 2 keen and a 0' => [[3, 2, 1, 1, 0], 5, SuggestedMode::Split],
    '5 members, 3 keen without a 0' => [[3, 3, 2, 1, 1], 5, SuggestedMode::Undecided],
    '5 members, 2 keen without a 0' => [[3, 2, 1, 1, 1], 5, SuggestedMode::Undecided],
    '5 members, 1 keen and a 0' => [[3, 1, 1, 0, 0], 5, SuggestedMode::Undecided],
    '5 members, only 4 voted' => [[3, 3, 3, 3], 5, SuggestedMode::Undecided],
    '2 members, both keen' => [[2, 2], 2, SuggestedMode::Together],
    '2 members, 1 keen and a 0' => [[3, 0], 2, SuggestedMode::Undecided],
    '3 members, 2 keen and a 0' => [[3, 2, 0], 3, SuggestedMode::Together],
    '3 members, 1 keen and a 0' => [[3, 1, 0], 3, SuggestedMode::Undecided],
    '1 member, must do' => [[3], 1, SuggestedMode::Undecided],
    '4 members, 3 keen' => [[2, 2, 2, 0], 4, SuggestedMode::Together],
    '4 members, 2 keen and a 0' => [[3, 2, 1, 0], 4, SuggestedMode::Split],
    '4 members, 2 keen without a 0' => [[3, 2, 1, 1], 4, SuggestedMode::Undecided],
]);

test('AC9: the interested group of a split idea is the members who scored 2 or more', function () {
    $score = new IdeaScore([7 => 3, 4 => 0, 9 => 2, 2 => 1, 5 => 0], 5);

    expect($score->mode())->toBe(SuggestedMode::Split)
        ->and($score->interested())->toBe([7, 9]);
});

it('gives every vote score a label and emoji and every mode a label', function () {
    expect(array_map(fn (VoteScore $score) => [$score->value, $score->label(), $score->emoji()], VoteScore::cases()))->toBe([
        [0, 'Skip it', '👎'],
        [1, 'Happy to go along', '🤷'],
        [2, 'Keen', '👍'],
        [3, 'Must do', '⭐'],
    ])->and(array_map(fn (SuggestedMode $mode) => [$mode->value, $mode->label()], SuggestedMode::cases()))->toBe([
        ['together', 'Together'],
        ['split', 'Split'],
        ['undecided', 'Undecided'],
    ]);
});

it('treats a trip with no members as undecided without consensus', function () {
    $score = new IdeaScore([], 0);

    expect($score->mode())->toBe(SuggestedMode::Undecided)
        ->and($score->hasConsensus())->toBeFalse();
});
