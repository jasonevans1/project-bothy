<?php

declare(strict_types=1);

it('ranks the ideas board by group score, counting only current members\' votes and leaving out passed ideas', function () {
    [$alex, $priya, $owen] = aTripWith('Priya', 'Owen');

    $skye = $priya->addsIdea('Isle of Skye day trip', category: 'Day trip');
    $castle = $alex->suggests('Edinburgh Castle');
    $golf = $owen->suggests('Old Course tee time');
    $alex->suggests('Loch Ness cruise', status: 'passed');

    $alex->votes('Keen', on: $castle);
    $priya->votes('Happy to go along', on: $castle);
    $priya->votes('Keen', on: $skye);
    $owen->votes('Must do', on: $skye);
    $owen->votes('Must do', on: $golf);

    $alex->removes($owen);

    expect($priya->ideasBoard())
        ->toShowIdeasRanked([
            'Edinburgh Castle' => 3,
            'Isle of Skye day trip' => 2,
            'Old Course tee time' => 0,
        ])
        ->notToMention('Loch Ness cruise');
});
