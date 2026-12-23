<?php

declare(strict_types=1);

it('lets only the organizer decide an idea\'s status, records who decided, and shows each change in the activity feed', function () {
    itIsNow('2028-03-01 09:00', 'Europe/London');
    [$alex, $priya] = aTripWith('Priya');
    $skye = $priya->suggests('Isle of Skye day trip');

    hoursPass(1);
    expect(fn () => $priya->moves($skye, to: 'planned'))->toBeRefused();
    $alex->moves($skye, to: 'shortlisted');
    hoursPass(1);
    $alex->moves($skye, to: 'planned');
    hoursPass(1);

    expect($priya->home())
        ->toShowActivityFeed([
            ['Alex moved Isle of Skye day trip to planned', '1 hour ago'],
            ['Alex moved Isle of Skye day trip to shortlisted', '2 hours ago'],
            ['Priya added Isle of Skye day trip', '3 hours ago'],
        ])
        ->notToMention('Priya moved');

    expect($priya->ideaPage($skye))->toMention('Decided by Alex');
});
