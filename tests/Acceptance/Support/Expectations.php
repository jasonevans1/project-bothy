<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Expectations decide what counts as correct for the acceptance scenarios.
 * They read the trip home as a traveller sees it: visible text, in order.
 */

/** Position of each phrase in the text, failing if any is missing or appears more than once. */
function phrasePositions(string $text, string ...$phrases): array
{
    return array_map(function (string $phrase) use ($text): int {
        expect(substr_count($text, $phrase))->toBe(1, "Expected the trip home to show \"{$phrase}\" exactly once.\nPage text: {$text}");

        return (int) strpos($text, $phrase);
    }, $phrases);
}

function expectInOrder(string $text, string ...$phrases): void
{
    $positions = phrasePositions($text, ...$phrases);
    $sorted = $positions;
    sort($sorted);

    expect($positions)->toBe($sorted, 'Expected these in this order: '.implode(' | ', $phrases)."\nPage text: {$text}");
}

expect()->extend('toMention', function (string $phrase) {
    /** @var TripHome $home */
    $home = $this->value;
    phrasePositions($home->text(), $phrase);

    return $this;
});

expect()->extend('notToMention', function (string ...$phrases) {
    /** @var TripHome $home */
    $home = $this->value;
    $text = $home->text();

    foreach ($phrases as $phrase) {
        expect(str_contains($text, $phrase))->toBeFalse("Expected the trip home not to show \"{$phrase}\".\nPage text: {$text}");
    }

    return $this;
});

/** "N ideas you haven't voted on", linking to the ideas board filtered to ideas not voted by me. */
expect()->extend('toShowUnvotedIdeas', function (int $count) {
    /** @var TripHome $home */
    $home = $this->value;
    phrasePositions($home->text(), "{$count} ideas you haven't voted on");

    $link = e(route('trips.ideas', [$home->trip, 'filter' => 'not-voted']));
    expect(str_contains($home->html, 'href="'.$link.'"'))->toBeTrue("Expected a link to the ideas not voted on ({$link}).");

    return $this;
});

/** The given items appear, each exactly once, in this order. */
expect()->extend('toListInOrder', function (string ...$items) {
    /** @var TripHome $home */
    $home = $this->value;
    expectInOrder($home->text(), ...$items);

    return $this;
});

/**
 * Status blocks in this order, each with its status as people say it.
 *
 * @param  array<string, string>  $blocks  title => status ("under review")
 */
expect()->extend('toShowStatusBlocks', function (array $blocks) {
    /** @var TripHome $home */
    $home = $this->value;
    $text = $home->text();
    $titles = array_keys($blocks);
    expectInOrder($text, ...$titles);

    $positions = phrasePositions($text, ...$titles);
    foreach ($titles as $i => $title) {
        $end = $positions[$i + 1] ?? strlen($text);
        $card = substr($text, $positions[$i], $end - $positions[$i]);
        expect(str_contains($card, $blocks[$title]))->toBeTrue("Expected \"{$title}\" to show the status \"{$blocks[$title]}\". Card text: {$card}");
    }

    return $this;
});

/**
 * The activity feed, newest first: each entry is [what happened, when].
 *
 * @param  list<array{0: string, 1: string}>  $entries
 */
expect()->extend('toShowActivityFeed', function (array $entries) {
    /** @var TripHome $home */
    $home = $this->value;
    $text = $home->text();
    $sentences = array_column($entries, 0);
    expectInOrder($text, ...$sentences);

    $positions = phrasePositions($text, ...$sentences);
    foreach ($entries as $i => [$sentence, $when]) {
        $end = $positions[$i + 1] ?? strlen($text);
        $entry = substr($text, $positions[$i], $end - $positions[$i]);
        expect(str_contains($entry, $when))->toBeTrue("Expected \"{$sentence}\" to say when: \"{$when}\". Entry text: {$entry}");
    }

    return $this;
});

/** The action is refused (403). Any other failure, including "Not implemented yet", is rethrown. */
expect()->extend('toBeRefused', function () {
    /** @var Closure $action */
    $action = $this->value;

    try {
        $action();
    } catch (AuthorizationException) {
        return $this;
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);

        return $this;
    }

    expect(false)->toBeTrue('Expected the action to be refused, but it was allowed.');

    return $this;
});

/**
 * The ideas board shows exactly these ideas, in this order, each card showing its title
 * and then "Group score N". No other idea card ("Group score N") is on the page.
 *
 * @param  array<string, int>  $ideas  title => group score, in board order
 */
expect()->extend('toShowIdeasRanked', function (array $ideas) {
    /** @var Page $board */
    $board = $this->value;
    $text = $board->text();
    $titles = array_keys($ideas);
    expectInOrder($text, ...$titles);

    preg_match_all('/Group score (\d+)/', $text, $shown);
    expect(array_map('intval', $shown[1]))->toBe(array_values($ideas), "Expected the board's group scores, in order, to be exactly these.\nPage text: {$text}");

    $positions = phrasePositions($text, ...$titles);
    foreach ($titles as $i => $title) {
        $end = $positions[$i + 1] ?? strlen($text);
        $card = substr($text, $positions[$i], $end - $positions[$i]);
        expect((bool) preg_match('/Group score '.$ideas[$title].'(?!\d)/', $card))->toBeTrue("Expected \"{$title}\" to show \"Group score {$ideas[$title]}\". Card text: {$card}");
    }

    return $this;
});

/**
 * Photos on the page that are stored in our own photos disk.
 *
 * @return list<string> paths on the photos disk
 */
function ourPhotosOn(Page $page): array
{
    $prefix = Storage::disk(config()->string('filesystems.photos'))->url('ideas/');
    preg_match_all('/<img\b[^>]*\bsrc="([^"]*)"/i', $page->html, $images);

    $ours = array_filter(array_map(fn (string $src): string => html_entity_decode($src, ENT_QUOTES | ENT_HTML5), $images[1]), fn (string $src): bool => str_starts_with($src, $prefix));

    return array_values(array_map(fn (string $src): string => 'ideas/'.substr($src, strlen($prefix)), $ours));
}

/** An idea page with exactly this title, and this description (or none at all). */
expect()->extend('toShowIdea', function (string $title, ?string $description) {
    /** @var Page $page */
    $page = $this->value;
    $text = $page->text();
    phrasePositions($text, $title);

    if ($description === null) {
        expect(str_contains($text, 'Description'))->toBeFalse("Expected the idea to have no description.\nPage text: {$text}");
    } else {
        phrasePositions($text, "Description {$description}");
    }

    return $this;
});

/**
 * The idea page shows one photo, and it is our own copy of the page's photo: an image
 * stored on our photos disk, with no trace of the original photo's link on the page.
 */
expect()->extend('toShowOurOwnCopyOfThePhotoFrom', function (string $photoLink) {
    /** @var Page $page */
    $page = $this->value;
    $disk = Storage::disk(config()->string('filesystems.photos'));
    $photos = ourPhotosOn($page);

    expect($photos)->toHaveCount(1, 'Expected the idea page to show exactly one photo from our own storage.');
    expect($disk->exists($photos[0]))->toBeTrue("Expected the photo {$photos[0]} to be stored on our photos disk.");
    expect((new finfo(FILEINFO_MIME_TYPE))->buffer((string) $disk->get($photos[0])))->toBeIn(['image/png', 'image/jpeg', 'image/webp'], 'Expected the stored photo to be a real image.');
    expect(str_contains($page->html, $photoLink) || str_contains($page->html, e($photoLink)))->toBeFalse("Expected the page not to load the photo from {$photoLink}.");

    return $this;
});

/** The idea page shows no photo, and nothing was copied to our photos disk. */
expect()->extend('toHaveNoPhoto', function () {
    /** @var Page $page */
    $page = $this->value;

    expect(ourPhotosOn($page))->toBe([], 'Expected the idea page to show no photo.');
    expect(preg_match('/<img\b/i', $page->html))->toBe(0, 'Expected no image at all on the idea page.');
    expect(Storage::disk(config()->string('filesystems.photos'))->allFiles('ideas'))->toBe([], 'Expected nothing copied to our photos disk.');

    return $this;
});
