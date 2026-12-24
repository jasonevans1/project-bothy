<?php

declare(strict_types=1);

it('lists split ideas grouped by who is interested, so the golf rounds show up under the golfers', function () {
    [$alex, $priya, $owen, $nina, $lucy, $sam] = aTripWith('Priya', 'Owen', 'Nina', 'Lucy', 'Sam');

    $oldCourse = $alex->suggests('Old Course tee time');
    $kingsbarns = $owen->suggests('Kingsbarns round');
    $potter = $priya->suggests('Harry Potter walking tour');
    $castle = $nina->suggests('Edinburgh Castle');
    $skye = $lucy->suggests('Isle of Skye day trip');

    // The golfers are keen, two others would skip. Sam was keen too, but he is removed.
    $alex->votes('Must do', on: $oldCourse);
    $owen->votes('Must do', on: $oldCourse);
    $priya->votes('Skip', on: $oldCourse);
    $nina->votes('Skip', on: $oldCourse);
    $lucy->votes('Happy to go along', on: $oldCourse);
    $sam->votes('Keen', on: $oldCourse);

    $alex->votes('Keen', on: $kingsbarns);
    $owen->votes('Must do', on: $kingsbarns);
    $priya->votes('Skip', on: $kingsbarns);
    $nina->votes('Happy to go along', on: $kingsbarns);
    $lucy->votes('Skip', on: $kingsbarns);

    // Three keen, Alex would skip.
    $priya->votes('Must do', on: $potter);
    $nina->votes('Keen', on: $potter);
    $lucy->votes('Keen', on: $potter);
    $alex->votes('Skip', on: $potter);
    $owen->votes('Happy to go along', on: $potter);

    // Everyone keen: together, not split.
    foreach ([$alex, $priya, $owen, $nina, $lucy] as $traveller) {
        $traveller->votes('Keen', on: $castle);
    }

    // Looks split, but Nina and Lucy have not voted yet: undecided.
    $alex->votes('Must do', on: $skye);
    $owen->votes('Keen', on: $skye);
    $priya->votes('Skip', on: $skye);

    $alex->removes($sam);

    expect($nina->interestMatrix())->toShowSplitIdeas([
        'Alex + Owen' => ['Old Course tee time', 'Kingsbarns round'],
        'Priya + Nina + Lucy' => ['Harry Potter walking tour'],
    ]);
});
