<?php

declare(strict_types=1);

it('puts the trip dates on the Dates page, keeps every timed date at the same moment when the timezones or dates change, and never touches the golf block', function () {
    [$alex] = aTripWith('Priya');
    itIsNow('2028-06-01 09:00', 'America/Chicago');

    $alex->addsToCalendar('trip', 'Golf block', on: '2028-07-21');
    $alex->addsDate('meeting', 'Final planning call', on: '2028-07-10', at: '19:00');

    $alex->setsTripDatesInSettings('2028-07-17', '2028-07-26');
    $alex->addsDate('meeting', 'Old Course tee time', on: '2028-07-21', at: '07:10');

    expect($alex->datesPage())->toShowDates(upcoming: [
        'July 2028' => [
            'Final planning call' => ['7:00 PM CDT', 'in 39 days'],
            'Trip starts' => ['in 46 days'],
            'Golf block' => ['in 50 days'],
            'Old Course tee time' => ['7:10 AM BST', 'in 50 days'],
            'Trip ends' => ['in 55 days'],
        ],
    ]);

    // Owen's family moves east: plans are now made on New York time.
    $alex->setsTimezonesInSettings(planning: 'America/New_York', trip: 'Europe/London');

    expect($alex->datesPage())->toShowDates(upcoming: [
        'July 2028' => [
            'Final planning call' => ['8:00 PM EDT', 'in 39 days'],
            'Trip starts' => ['in 46 days'],
            'Golf block' => ['in 50 days'],
            'Old Course tee time' => ['7:10 AM BST', 'in 50 days'],
            'Trip ends' => ['in 55 days'],
        ],
    ]);

    // Without trip dates, the tee time is shown on planning time, still at the same moment.
    $alex->clearsTripDatesInSettings();

    expect($alex->datesPage())
        ->toShowDates(upcoming: [
            'July 2028' => [
                'Final planning call' => ['8:00 PM EDT', 'in 39 days'],
                'Golf block' => ['in 50 days'],
                'Old Course tee time' => ['2:10 AM EDT', 'in 50 days'],
            ],
        ])
        ->notToMention('Trip starts', 'Trip ends');
});
