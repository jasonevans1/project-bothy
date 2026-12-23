<?php

declare(strict_types=1);

it('quietly ignores a link to an internal address, directly or through a redirect, and saves the idea with the member\'s own words', function () {
    [$alex, $priya] = aTripWith('Priya');
    anInternalPage('http://intranet.bothy.test/admin',
        title: 'Admin console',
        description: 'Database passwords for every server',
        photo: 'http://intranet.bothy.test/logo.png');
    anInternalPage('http://169.254.169.254/latest/meta-data/',
        title: 'Cloud server keys',
        description: 'Secret access key for the production account',
        photo: 'http://169.254.169.254/latest/logo.png');
    aLinkThatRedirects('https://short.link/skye', to: 'http://169.254.169.254/latest/meta-data/');

    $castle = $priya->addsIdeaFromLink('http://intranet.bothy.test/admin', category: 'Sight', title: 'Stirling Castle');
    $skye = $priya->addsIdeaFromLink('https://short.link/skye', category: 'Day trip', title: 'Isle of Skye day trip', description: 'Fairy Pools and the Old Man of Storr');

    expect($alex->ideaPage($castle))
        ->toShowIdea('Stirling Castle', description: null)
        ->notToMention('Admin console', 'Database passwords for every server')
        ->toHaveNoPhoto();

    expect($alex->ideaPage($skye))
        ->toShowIdea('Isle of Skye day trip', description: 'Fairy Pools and the Old Man of Storr')
        ->notToMention('Cloud server keys', 'Secret access key for the production account')
        ->toHaveNoPhoto();
});
