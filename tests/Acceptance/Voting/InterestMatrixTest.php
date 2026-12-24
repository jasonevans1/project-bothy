<?php

declare(strict_types=1);

it('shows every current member\'s vote on each idea with its group score, consensus and suggested mode, leaving out a removed member and passed ideas', function () {
    [$alex, $priya, $owen, $nina, $lucy, $sam] = aTripWith('Priya', 'Owen', 'Nina', 'Lucy', 'Sam');

    $castle = $alex->suggests('Edinburgh Castle');
    $skye = $priya->suggests('Isle of Skye day trip');
    $golf = $owen->suggests('Old Course tee time');
    $stirling = $nina->suggests('Stirling Castle');
    $loch = $lucy->suggests('Loch Ness cruise', status: 'passed');

    // Everyone keen: together, with consensus. Sam's Skip must not spoil it once he is removed.
    $alex->votes('Must do', on: $castle);
    $priya->votes('Keen', on: $castle);
    $owen->votes('Keen', on: $castle);
    $nina->votes('Must do', on: $castle);
    $lucy->votes('Keen', on: $castle);
    $sam->votes('Skip', on: $castle);

    // Lucy has not voted yet: undecided, however keen the others are.
    $alex->votes('Must do', on: $skye);
    $priya->votes('Must do', on: $skye);
    $owen->votes('Must do', on: $skye);
    $nina->votes('Keen', on: $skye);

    // Two golfers keen, two Skips: split.
    $alex->votes('Must do', on: $golf);
    $owen->votes('Keen', on: $golf);
    $priya->votes('Skip', on: $golf);
    $nina->votes('Skip', on: $golf);
    $lucy->votes('Happy to go along', on: $golf);
    $sam->votes('Must do', on: $golf);

    // Everyone happy to go along: consensus, but nobody keen, so undecided.
    foreach ([$alex, $priya, $owen, $nina, $lucy] as $traveller) {
        $traveller->votes('Happy to go along', on: $stirling);
    }

    $alex->votes('Must do', on: $loch);

    $alex->removes($sam);

    expect($priya->interestMatrix())->toShowMatrix([
        'Edinburgh Castle' => [
            'votes' => ['Alex' => 'Must do', 'Priya' => 'Keen', 'Owen' => 'Keen', 'Nina' => 'Must do', 'Lucy' => 'Keen'],
            'group score' => 12, 'consensus' => true, 'mode' => 'together',
        ],
        'Isle of Skye day trip' => [
            'votes' => ['Alex' => 'Must do', 'Priya' => 'Must do', 'Owen' => 'Must do', 'Nina' => 'Keen', 'Lucy' => null],
            'group score' => 11, 'consensus' => false, 'mode' => 'undecided',
        ],
        'Old Course tee time' => [
            'votes' => ['Alex' => 'Must do', 'Priya' => 'Skip', 'Owen' => 'Keen', 'Nina' => 'Skip', 'Lucy' => 'Happy to go along'],
            'group score' => 6, 'consensus' => false, 'mode' => 'split',
        ],
        'Stirling Castle' => [
            'votes' => ['Alex' => 'Happy to go along', 'Priya' => 'Happy to go along', 'Owen' => 'Happy to go along', 'Nina' => 'Happy to go along', 'Lucy' => 'Happy to go along'],
            'group score' => 5, 'consensus' => true, 'mode' => 'undecided',
        ],
    ]);
});
