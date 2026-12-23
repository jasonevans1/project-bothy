<?php

declare(strict_types=1);

use App\Actions\FetchLinkPreview;
use App\Models\Member;
use App\Support\SafeFetch;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->app->instance(SafeFetch::class, new SafeFetch(fn (): array => ['93.184.216.34']));
});

it('returns the title, description and image of a public page', function () {
    Http::fake(['https://example.com/tour' => Http::response(
        '<meta property="og:title" content="Distillery Tour"><meta property="og:description" content="A tasting."><meta property="og:image" content="https://example.com/tour.png">',
        200,
        ['Content-Type' => 'text/html; charset=UTF-8'],
    )]);

    expect(app(FetchLinkPreview::class)->handle(Member::factory()->create(), 'https://example.com/tour'))->toBe([
        'title' => 'Distillery Tour',
        'description' => 'A tasting.',
        'image' => 'https://example.com/tour.png',
    ]);
});

it('resolves the image against the final url after a redirect', function () {
    Http::fake([
        'https://short.example.com/x' => Http::response('', 302, ['Location' => 'https://example.com/places/skye']),
        'https://example.com/places/skye' => Http::response(
            '<meta property="og:image" content="photo.png">',
            200,
            ['Content-Type' => 'application/xhtml+xml'],
        ),
    ]);

    expect(app(FetchLinkPreview::class)->handle(Member::factory()->create(), 'https://short.example.com/x'))
        ->toMatchArray(['image' => 'https://example.com/places/photo.png']);
});

it('returns null for non-html responses, refused addresses and failed fetches', function () {
    Http::fake([
        'https://example.com/menu.pdf' => Http::response('<title>Menu</title>', 200, ['Content-Type' => 'application/pdf']),
        'https://example.com/blank' => Http::response('<p>Nothing to see</p>', 200, ['Content-Type' => 'text/html']),
        'https://example.com/down' => Http::failedConnection(),
    ]);
    $member = Member::factory()->create();
    $preview = app(FetchLinkPreview::class);

    expect($preview->handle($member, 'https://example.com/menu.pdf'))->toBeNull()
        ->and($preview->handle($member, 'https://example.com/blank'))->toBeNull()
        ->and($preview->handle($member, 'https://example.com/down'))->toBeNull()
        ->and($preview->handle($member, 'http://127.0.0.1/'))->toBeNull();
});

it('stops fetching after 20 previews a minute for the same member', function () {
    Http::fake(['*' => Http::response('<title>Skye</title>', 200, ['Content-Type' => 'text/html'])]);
    [$member, $other] = Member::factory()->count(2)->create();
    $preview = app(FetchLinkPreview::class);

    foreach (range(1, 20) as $attempt) {
        expect($preview->handle($member, 'https://example.com/'))->not->toBeNull();
    }

    expect($preview->handle($member, 'https://example.com/'))->toBeNull();
    Http::assertSentCount(20);

    expect($preview->handle($other, 'https://example.com/'))->not->toBeNull();

    $this->travel(61)->seconds();

    expect($preview->handle($member, 'https://example.com/'))->not->toBeNull();
});
