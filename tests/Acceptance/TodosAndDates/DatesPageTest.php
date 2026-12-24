<?php

declare(strict_types=1);

it('lists dates by month with their time in the right timezone and days counted from home\'s today, past ones tucked away', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->setsTripDates('2028-07-17', '2028-07-26');
    itIsNow('2028-06-01 09:00', 'America/Chicago');

    $alex->addsDate('deadline', 'Golf deposit due', on: '2028-06-15', at: '19:00');
    $alex->addsDate('meeting', 'Edinburgh Castle tour', on: '2028-07-20', at: '09:30');
    $alex->addsDate('meeting', 'Planning call', on: '2028-06-01', at: '20:00');
    $alex->addsDate('deadline', 'Passport photos', on: '2028-05-20');
    $alex->addsDate('meeting', 'Flights booked', on: '2028-01-15', at: '19:00');
    $priya->addsDate('personal', 'Flight to Edinburgh', on: '2028-07-16');

    expect($alex->datesPage())->toShowDates(
        upcoming: [
            'June 2028' => [
                'Planning call' => ['8:00 PM CDT', 'today'],
                'Golf deposit due' => ['7:00 PM CDT', 'in 14 days'],
            ],
            'July 2028' => [
                'Flight to Edinburgh' => ['Priya', 'in 45 days'],
                'Edinburgh Castle tour' => ['9:30 AM BST', 'in 49 days'],
            ],
        ],
        past: [
            'Passport photos' => ['12 days ago'],
            'Flights booked' => ['7:00 PM CST', '138 days ago'],
        ],
    );
});
