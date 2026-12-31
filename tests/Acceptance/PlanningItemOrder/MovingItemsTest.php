<?php

declare(strict_types=1);

it('offers the organizer the moves that are possible on each planning item in view, and offers a member none', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->hasStatusBlocks([
        'Rental car' => 'done',
        'Flights' => 'not started',
        'Edinburgh hotel' => 'in progress',
        'Golf package' => 'under review',
    ]);

    // The rental car is done and out of sight, so Flights is first in the list.
    expect($alex->home())->toOfferMoves([
        'Flights' => ['down'],
        'Edinburgh hotel' => ['up', 'down'],
        'Golf package' => ['up'],
    ]);

    expect($priya->home())->toOfferNoMoves();
});

it('moves a planning item past a hidden done item, so one move up always shows', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->hasStatusBlocks([
        'Flights' => 'not started',
        'Rental car' => 'done',
        'Golf package' => 'under review',
    ]);

    $alex->movesUp('Golf package');

    expect($priya->home())->toShowStatusBlocks([
        'Golf package' => 'Under review',
        'Flights' => 'Not started',
    ]);

    // The done item keeps its own place in the middle.
    expect($priya->homeShowingDoneItems())->toShowStatusBlocks([
        'Golf package' => 'Under review',
        'Rental car' => 'Done',
        'Flights' => 'Not started',
    ]);
});
