<?php

declare(strict_types=1);

it('lists the members on the home, and leaves out anyone removed', function () {
    [$alex, $priya, $owen] = aTripWith('Priya', 'Owen');

    expect($priya->home())->toListMembers(['Alex' => 'Organizer', 'Owen' => 'Member', 'Priya' => 'Member']);

    $alex->removes($owen);

    expect($priya->home())->toListMembers(['Alex' => 'Organizer', 'Priya' => 'Member']);
});
