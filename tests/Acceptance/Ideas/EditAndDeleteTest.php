<?php

declare(strict_types=1);

it('lets only the person who suggested an idea or the organizer change or delete it, and deleted ideas disappear', function () {
    [$alex, $priya, $kate] = aTripWith('Priya', 'Kate');
    $skye = $priya->suggests('Isle of Skye day trip');
    $castle = $priya->suggests('Edinburgh Castle');
    $talisker = $kate->suggests('Talisker distillery tour');
    $guinness = $kate->suggests('Guinness Storehouse');
    $alex->votes('Keen', on: $skye);

    expect(fn () => $kate->deletes($skye))->toBeRefused();
    expect(fn () => $kate->renames($castle, to: 'Glasgow Necropolis'))->toBeRefused();

    $priya->renames($castle, to: 'Stirling Castle');
    $kate->deletes($guinness);
    $alex->deletes($talisker);

    expect($kate->ideasBoard())
        ->toShowIdeasRanked([
            'Isle of Skye day trip' => 2,
            'Stirling Castle' => 0,
        ])
        ->notToMention('Edinburgh Castle', 'Glasgow Necropolis', 'Talisker distillery tour', 'Guinness Storehouse');

    expect($kate->home())->toShowUnvotedIdeas(2);
});
