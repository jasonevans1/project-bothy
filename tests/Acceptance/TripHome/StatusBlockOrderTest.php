<?php

declare(strict_types=1);

it('lets only the organizer move status blocks up, and every member sees the new order', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->hasStatusBlocks([
        'Flights' => 'not started',
        'Edinburgh hotel' => 'not started',
        'Golf package' => 'under review',
    ]);

    $alex->movesUp('Golf package');
    $alex->movesUp('Golf package');
    $alex->movesUp('Golf package');

    expect(fn () => $priya->movesUp('Edinburgh hotel'))->toBeRefused();

    expect($priya->home())->toShowStatusBlocks([
        'Golf package' => 'under review',
        'Flights' => 'not started',
        'Edinburgh hotel' => 'not started',
    ]);
});
