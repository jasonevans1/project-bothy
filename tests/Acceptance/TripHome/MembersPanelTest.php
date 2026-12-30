<?php

declare(strict_types=1);

it('keeps the members behind a counted button, and leaves out anyone removed', function () {
    [$alex, $priya, $owen] = aTripWith('Priya', 'Owen');

    expect($priya->home())->toKeepMembersInAPanel(['Alex' => 'Organizer', 'Owen' => 'Member', 'Priya' => 'Member']);

    $alex->removes($owen);

    expect($priya->home())->toKeepMembersInAPanel(['Alex' => 'Organizer', 'Priya' => 'Member']);
});
