<?php

declare(strict_types=1);

it('shows a member only the ideas, to-dos and deadlines that need them, counted from their own today', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->setsTripDates('2028-07-17', '2028-07-26');

    // Evening of 1 June back home; it is already 2 June in Scotland.
    itIsNow('2028-06-01 20:00', 'America/Chicago');

    $priya->votes('Skip', on: $alex->suggests('Isle of Skye day trip'));
    $alex->votes('Keen', on: $alex->suggests('Edinburgh Castle'));
    $alex->suggests('Guinness Storehouse');
    $alex->suggests('Loch Ness cruise', status: 'passed');

    $priya->hasToDo('Check Edinburgh train times', due: '2028-05-28');
    $priya->hasToDo('Renew passport', due: '2028-06-10');
    $priya->hasToDo('Book Dublin hotel', due: '2028-06-15');
    $priya->hasToDo('Buy midge spray', due: '2028-06-16');
    $priya->hasToDo('Pay golf deposit share', due: '2028-06-05', done: true);
    $alex->hasToDo('Book rental car', due: '2028-06-05');

    $alex->addsToCalendar('deadline', 'Passport photos', on: '2028-05-31');
    $alex->addsToCalendar('window', 'Ferry bookings open', on: '2028-06-20');
    $alex->addsToCalendar('meeting', 'Planning call', on: '2028-06-05');
    $alex->addsToCalendar('deadline', 'Golf deposit due', on: '2028-07-01');
    $alex->addsToCalendar('deadline', 'Final hotel payment', on: '2028-07-02');

    // The calendar beside it shows every date, so look only at what needs Priya.
    expect($priya->home()->section('Needs your attention'))
        ->toShowUnvotedIdeas(2)
        ->toListInOrder('Check Edinburgh train times', 'Renew passport', 'Book Dublin hotel')
        ->toListInOrder('Ferry bookings open', 'Golf deposit due')
        ->notToMention('Buy midge spray', 'Pay golf deposit share', 'Book rental car', 'Passport photos', 'Planning call', 'Final hotel payment');
});
