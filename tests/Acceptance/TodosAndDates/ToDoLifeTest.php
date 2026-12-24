<?php

declare(strict_types=1);

it('follows a to-do for an idea from being added, to done in the feed, to undone again', function () {
    [$alex, $priya, $owen] = aTripWith('Priya', 'Owen');
    $alex->setsTripDates('2028-07-17', '2028-07-26');

    // Evening of 1 June back home; it is already 2 June in Scotland.
    itIsNow('2028-06-01 20:00', 'America/Chicago');

    $skye = $alex->suggests('Isle of Skye day trip');
    $owen->hasToDo('Pack waterproofs');
    $owen->hasToDo('Call the golf club', due: '2028-06-01');
    $owen->hasToDo('Renew passport', due: '2028-05-28');
    $priya->hasToDo('Buy midge spray', due: '2028-05-30');

    $priya->addsToDo('Book the Skye ferry', assignedTo: $owen, due: '2028-06-10', for: $skye);

    expect($owen->ideaPage($skye))
        ->toMention('Book the Skye ferry')
        ->notToMention('Renew passport', 'Call the golf club');

    expect($owen->toDos('Mine'))
        ->toShowToDos([
            'Renew passport' => true,
            'Call the golf club' => false,
            'Book the Skye ferry' => false,
            'Pack waterproofs' => false,
        ])
        ->notToMention('Buy midge spray');

    $owen->marksDone('Book the Skye ferry');

    expect($alex->home())->toMention('Owen completed Book the Skye ferry');
    expect($owen->toDos('Mine'))->notToMention('Book the Skye ferry');
    expect($owen->toDos('Done'))
        ->toShowToDos(['Book the Skye ferry' => false])
        ->notToMention('Renew passport', 'Call the golf club', 'Pack waterproofs', 'Buy midge spray');

    $owen->marksNotDone('Book the Skye ferry');

    expect($alex->home())->notToMention('Owen completed Book the Skye ferry');
    expect($owen->toDos('Mine'))->toShowToDos([
        'Renew passport' => true,
        'Call the golf club' => false,
        'Book the Skye ferry' => false,
        'Pack waterproofs' => false,
    ]);
});
