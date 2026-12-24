<?php

declare(strict_types=1);

it('saves, changes and clears my vote with its note, and refuses a vote on a passed idea', function () {
    [$alex, $priya, $owen] = aTripWith('Priya', 'Owen');
    $skye = $alex->suggests('Isle of Skye day trip');
    $loch = $alex->suggests('Loch Ness cruise', status: 'passed');
    $owen->votes('Keen', on: $skye);

    $priya->tapsVote('Must do', on: $skye);
    $priya->addsNote('Only if the ferry is running', on: $skye);

    expect($alex->ideaPage($skye))
        ->toShowGroupScore(5, voted: 2, of: 3)
        ->toMention('Only if the ferry is running');

    $priya->tapsVote('Keen', on: $skye);

    expect($alex->ideaPage($skye))
        ->toShowGroupScore(4, voted: 2, of: 3)
        ->toMention('Only if the ferry is running');

    $priya->tapsVote('Keen', on: $skye);

    expect($alex->ideaPage($skye))
        ->toShowGroupScore(2, voted: 1, of: 3)
        ->notToMention('Only if the ferry is running');

    $priya->tapsVote('Must do', on: $skye);

    expect($alex->ideaPage($skye))
        ->toShowGroupScore(5, voted: 2, of: 3)
        ->notToMention('Only if the ferry is running');

    expect(fn () => $priya->tapsVote('Must do', on: $loch))->toBeRefused();
    expect($alex->ideaPage($loch))->toShowGroupScore(0, voted: 0, of: 3);
});
