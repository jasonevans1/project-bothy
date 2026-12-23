<?php

declare(strict_types=1);

it('fills in only the fields left empty from a pasted link, and keeps the page\'s photo in our own storage', function () {
    [$alex, $priya, $kate] = aTripWith('Priya', 'Kate');
    aPublicPage('https://www.talisker.com/visit',
        title: 'Talisker Distillery Tour',
        description: 'A guided tour and tasting on the shores of Loch Harport, Isle of Skye.',
        photo: 'https://www.talisker.com/images/tour.png');
    aPublicPage('https://www.guinness-storehouse.com/',
        title: 'Guinness Storehouse | Home of Guinness',
        description: 'Seven floors of Guinness history, ending with a pint in the Gravity Bar.',
        photo: 'https://www.guinness-storehouse.com/og-image.png');

    $talisker = $priya->addsIdeaFromLink('https://www.talisker.com/visit', category: 'Distillery');
    $guinness = $kate->addsIdeaFromLink('https://www.guinness-storehouse.com/', category: 'Sight', title: 'Pint at the Guinness Storehouse');

    expect($alex->ideaPage($talisker))
        ->toShowIdea('Talisker Distillery Tour', description: 'A guided tour and tasting on the shores of Loch Harport, Isle of Skye.')
        ->toShowOurOwnCopyOfThePhotoFrom('https://www.talisker.com/images/tour.png');

    expect($alex->ideaPage($guinness))
        ->toShowIdea('Pint at the Guinness Storehouse', description: 'Seven floors of Guinness history, ending with a pint in the Gravity Bar.')
        ->notToMention('Guinness Storehouse | Home of Guinness')
        ->toShowOurOwnCopyOfThePhotoFrom('https://www.guinness-storehouse.com/og-image.png');
});
