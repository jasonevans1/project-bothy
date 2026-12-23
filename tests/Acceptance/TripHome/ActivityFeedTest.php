<?php

declare(strict_types=1);

it('keeps a removed member\'s activity in the feed, newest first, with how long ago it happened', function () {
    itIsNow('2028-03-01 09:00', 'Europe/London');
    [$alex] = aTripWith();

    $owen = $alex->invitesAndTheyJoin('Owen');
    hoursPass(2);
    $owen->suggests('Old Course tee time');
    hoursPass(1);
    $alex->removes($owen);

    expect($alex->home())->toShowActivityFeed([
        ['Owen added Old Course tee time', '1 hour ago'],
        ['Owen joined the trip', '3 hours ago'],
    ]);
});
