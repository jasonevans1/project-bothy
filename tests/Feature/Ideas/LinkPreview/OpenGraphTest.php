<?php

declare(strict_types=1);

use App\Support\OpenGraph;

it('reads the open graph title, description and image', function () {
    $html = <<<'HTML'
        <html><head>
        <title>Ignored</title>
        <meta property="og:title" content="Café Royal">
        <meta property="og:description" content="Oysters in Edinburgh">
        <meta property="og:image" content="https://example.com/photo.jpg">
        </head><body></body></html>
        HTML;

    expect((new OpenGraph)->parse($html, 'https://example.com/'))->toBe([
        'title' => 'Café Royal',
        'description' => 'Oysters in Edinburgh',
        'image' => 'https://example.com/photo.jpg',
    ]);
});

it('falls back to twitter tags, then the title element and meta description', function () {
    $twitter = <<<'HTML'
        <title>Ignored</title>
        <meta name="description" content="Ignored">
        <meta NAME="Twitter:Title" content="Tweet title">
        <meta name="twitter:description" content="Tweet description">
        <meta name="twitter:image" content="https://example.com/tweet.jpg">
        HTML;
    $plain = '<title>Page title</title><meta name="Description" content="Page description">';
    $secure = '<meta property="og:image:secure_url" content="https://example.com/secure.jpg">';
    $url = '<meta property="og:image:url" content="https://example.com/url.jpg">';

    $parser = new OpenGraph;

    expect($parser->parse($twitter, 'https://example.com/'))->toBe([
        'title' => 'Tweet title',
        'description' => 'Tweet description',
        'image' => 'https://example.com/tweet.jpg',
    ])->and($parser->parse($plain, 'https://example.com/'))->toBe([
        'title' => 'Page title',
        'description' => 'Page description',
        'image' => null,
    ])->and($parser->parse($secure, 'https://example.com/')['image'])->toBe('https://example.com/secure.jpg')
        ->and($parser->parse($url, 'https://example.com/')['image'])->toBe('https://example.com/url.jpg');
});

it('resolves relative and protocol-relative image urls against the page url', function (string $image, string $expected) {
    $html = '<meta property="og:image" content="'.$image.'">';

    expect((new OpenGraph)->parse($html, 'https://example.com/visit/tour?ref=1')['image'])->toBe($expected);
})->with([
    ['/images/a.png', 'https://example.com/images/a.png'],
    ['a.png', 'https://example.com/visit/a.png'],
    ['../a.png', 'https://example.com/a.png'],
    ['//cdn.example.net/a.png', 'https://cdn.example.net/a.png'],
    ['http://other.example.org/a.png', 'http://other.example.org/a.png'],
]);

it('drops non-http image urls such as data and javascript urls', function (string $image) {
    $html = '<meta property="og:image" content="'.$image.'">';

    expect((new OpenGraph)->parse($html, 'https://example.com/')['image'])->toBeNull();
})->with([
    'data:image/png;base64,iVBORw0KGgo=',
    'javascript:alert(1)',
    'JavaScript:alert(1)',
    'file:///etc/passwd',
    'ftp://example.com/a.png',
    'http:///missing-host.png',
]);

it('decodes entities, collapses whitespace and truncates to the form limits', function () {
    $html = "<meta property=\"og:title\" content=\"  Fish &amp;amp; Chips\n\t &amp; &#233;clairs&nbsp;&nbsp;here  \">"
        .'<meta property="og:description" content="'.str_repeat('é', 2100).'">';
    $long = '<title>'.str_repeat('é', 130).'</title>';

    $parser = new OpenGraph;
    $parsed = $parser->parse($html, 'https://example.com/');

    expect($parsed['title'])->toBe('Fish & Chips & éclairs here')
        ->and($parsed['description'])->toBe(str_repeat('é', 2000))
        ->and($parser->parse($long, 'https://example.com/')['title'])->toBe(str_repeat('é', 120));
});

it('returns nulls for empty, malformed or non-html input without warnings', function (string $html) {
    $previous = libxml_use_internal_errors(false);

    try {
        expect((new OpenGraph)->parse($html, 'https://example.com/'))
            ->toBe(['title' => null, 'description' => null, 'image' => null])
            ->and(libxml_use_internal_errors())->toBeFalse();
    } finally {
        libxml_use_internal_errors($previous);
    }
})->with([
    'empty' => '',
    'whitespace' => "  \n ",
    'plain text' => 'just some words',
    'json' => '{"title": "Nope"}',
    'broken markup' => '<<<meta property=og:title <div></p></',
    'binary' => "\x89PNG\r\n\x1a\n\x00\x00\xff\xfe",
    'blank tags' => '<title> </title><meta property="og:title" content=""><meta property="og:description" content="  "><meta property="og:image" content=" ">',
]);

it('falls back past a blank tag to the next one', function () {
    $html = '<title>Page title</title><meta property="og:title" content=" "><meta property="og:image" content=""><meta name="twitter:image" content="/a.png">';

    $parsed = (new OpenGraph)->parse($html, 'https://example.com/');

    expect($parsed['title'])->toBe('Page title')
        ->and($parsed['image'])->toBe('https://example.com/a.png');
});
