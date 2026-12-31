<?php

declare(strict_types=1);

it('keeps done planning items out of sight until a member asks to see them, without changing what the others see', function () {
    [$alex, $priya] = aTripWith('Priya');
    $alex->hasStatusBlocks([
        'Flights' => 'not started',
        'Rental car' => 'done',
        'Golf package' => 'under review',
    ]);

    expect($priya->home())
        ->toShowStatusBlocks([
            'Flights' => 'Not started',
            'Golf package' => 'Under review',
        ])
        ->notToMention('Rental car')
        ->toMention('Show done (1)');

    expect($priya->homeShowingDoneItems())->toShowStatusBlocks([
        'Flights' => 'Not started',
        'Rental car' => 'Done',
        'Golf package' => 'Under review',
    ]);

    expect($alex->home())->notToMention('Rental car');
});
