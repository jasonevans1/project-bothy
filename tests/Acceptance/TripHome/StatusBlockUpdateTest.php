<?php

declare(strict_types=1);

it('lets only the organizer update a status from the home, and every member sees the change', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->hasStatusBlocks([
        'Flights' => 'not started',
        'Edinburgh hotel' => 'not started',
    ]);

    $alex->updatesStatus('Flights', to: 'in progress');

    expect(fn () => $priya->updatesStatus('Edinburgh hotel', to: 'done'))->toBeRefused();

    expect($priya->home())
        ->toMention('Planning status')
        ->notToMention('Tap a status to update it')
        ->toShowStatusBlocks([
            'Flights' => 'in progress',
            'Edinburgh hotel' => 'not started',
        ]);
    expect($alex->home())->toMention('Tap a status to update it');
});
