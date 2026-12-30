<?php

declare(strict_types=1);

it('opens with the trip description, dates and days to go once the organizer sets them', function () {
    [$alex, $priya] = aTripWith('Priya');
    itIsNow('2028-07-01 09:00', 'America/Chicago');

    expect($priya->home())->toMention('Dates TBD')->notToMention('to go');

    $alex->describesTheTrip('Golf in St Andrews and castles in Edinburgh.');
    $alex->setsTripDatesInSettings('2028-07-17', '2028-07-26');

    expect($priya->home())
        ->toListInOrder(
            'Golf in St Andrews and castles in Edinburgh.',
            '17 Jul – 26 Jul 2028',
            '16 days to go',
            'Needs your attention 0',
        )
        ->notToMention('Dates TBD');
});

it('has a readable address that still works after the trip is renamed', function () {
    [$alex, $priya] = aTripWith('Priya');

    expect($alex->homeAddress())->toBe('/trips/scotland-2028');

    $alex->renamesTheTrip('Highlands and Dublin');

    expect($priya->homeAddress())->toBe('/trips/scotland-2028')
        ->and($priya->home())->toShowHeading('Highlands and Dublin');
});
