<?php

declare(strict_types=1);

use Dom\HTMLDocument;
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
 * @param  array<string, string>  $blocks  title => status ("Under review")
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
 * The moves a traveller can make right now, in page order: title => directions, top to bottom.
 * Only enabled buttons labelled "Move {title} up" or "Move {title} down" count, and only
 * those on the item itself, not ones tucked away in a menu.
 *
 * @return array<string, list<string>>
 */
function movesOfferedOn(TripHome $home): array
{
    $page = HTMLDocument::createFromString($home->html, LIBXML_NOERROR);
    $moves = [];

    foreach ($page->querySelectorAll('button[aria-label]:not([disabled])') as $button) {
        if ($button->closest('ui-menu') === null && preg_match('/^Move (.+) (up|down)$/', (string) $button->getAttribute('aria-label'), $label)) {
            $moves[$label[1]][] = $label[2];
        }
    }

    return $moves;
}

/**
 * The trip home offers exactly these moves, on these planning items, in this order.
 *
 * @param  array<string, list<string>>  $moves  title => directions, "up" before "down"
 */
expect()->extend('toOfferMoves', function (array $moves) {
    /** @var TripHome $home */
    $home = $this->value;
    expect(movesOfferedOn($home))->toBe($moves, 'Expected exactly these moves to be offered on the planning items.');

    return $this;
});

expect()->extend('toOfferNoMoves', function () {
    /** @var TripHome $home */
    $home = $this->value;
    expect(movesOfferedOn($home))->toBe([], 'Expected no moves to be offered on the planning items.');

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

/** The page's main heading is exactly this. */
expect()->extend('toShowHeading', function (string $heading) {
    /** @var TripHome $home */
    $home = $this->value;
    preg_match_all('#<h1\b[^>]*>(.*?)</h1>#si', $home->html, $headings);

    expect(array_map(fn (string $h): string => (new Page($h, $home->trip))->text(), $headings[1]))->toBe([$heading]);

    return $this;
});

/**
 * The home itself shows only "Members N"; the names and roles, exactly these and in this
 * order, are in the panel (dialog) it opens. For trips with no activity naming members.
 *
 * @param  array<string, string>  $members  name => role
 */
expect()->extend('toKeepMembersInAPanel', function (array $members) {
    /** @var TripHome $home */
    $home = $this->value;
    preg_match('#<dialog\b[^>]*data-modal="members"[^>]*>(.*?)</dialog>#si', $home->html, $panel);
    expect($panel)->not->toBeEmpty('Expected the trip home to have a members panel.');

    $list = implode(' ', array_map(fn (string $name): string => "{$name} {$members[$name]}", array_keys($members)));
    expect((new Page($panel[1], $home->trip))->text())->toBe("Members {$list}");

    $outside = (new Page((string) preg_replace('#<dialog\b.*?</dialog>#si', ' ', $home->html), $home->trip))->text();
    phrasePositions($outside, 'Members '.count($members));
    foreach (array_keys($members) as $name) {
        expect(str_contains($outside, $name))->toBeFalse("Expected \"{$name}\" only in the members panel.\nPage text: {$outside}");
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
        phrasePositions($text, 'About this idea No description yet.');
    } else {
        phrasePositions($text, "About this idea {$description}");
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

/*
 * --- Voting plan ---------------------------------------------------------------------
 */

/**
 * The idea page shows its group score ("Group score N" or "Group score: N") and how many
 * of the trip's current members have voted ("N of M voted"), each exactly once.
 */
expect()->extend('toShowGroupScore', function (int $score, int $voted, int $of) {
    /** @var Page $page */
    $page = $this->value;
    $text = $page->text();

    preg_match_all('/Group score:? (\d+)/', $text, $scores);
    expect(array_map('intval', $scores[1]))->toBe([$score], "Expected the idea page to show \"Group score {$score}\" exactly once.\nPage text: {$text}");

    preg_match_all('/(?<!\d)(\d+) of (\d+) voted/', $text, $votesIn, PREG_SET_ORDER);
    expect(array_map(fn (array $m): string => "{$m[1]} of {$m[2]}", $votesIn))->toBe(["{$voted} of {$of}"], "Expected the idea page to show \"{$voted} of {$of} voted\" exactly once.\nPage text: {$text}");

    return $this;
});

/** One member's cell in a matrix row: "Name: vote" (an emoji may sit between them). */
const MATRIX_CELL = '/(\p{L}+): (?:[^\p{L}\s]+ )?(Must do|Keen|Happy to go along|Skip(?: it)?|[Nn]ot voted)/u';

/** The matrix grid: the page text up to the "Split ideas" section, if there is one. */
function matrixGrid(Page $matrix): string
{
    $text = $matrix->text();
    $split = strpos($text, 'Split ideas');

    return $split === false ? $text : substr($text, 0, $split);
}

/**
 * The interest matrix shows exactly these ideas as rows, in this order. In each row:
 *  - every current member, in column order, as "Name: vote" (null = not voted), and nobody else;
 *  - the group score, as the only number in the row;
 *  - "Consensus" only when the idea has consensus;
 *  - the suggested mode (together, split or undecided), and no other mode.
 *
 * @param  array<string, array{votes: array<string, ?string>, 'group score': int, consensus: bool, mode: string}>  $rows  title => row, in matrix order
 */
expect()->extend('toShowMatrix', function (array $rows) {
    /** @var Page $matrix */
    $matrix = $this->value;
    $text = matrixGrid($matrix);
    $titles = array_keys($rows);
    expectInOrder($text, ...$titles);
    $positions = phrasePositions($text, ...$titles);

    $cellCount = preg_match_all(MATRIX_CELL, $text);
    $expectedCells = array_sum(array_map(fn (array $row): int => count($row['votes']), $rows));
    expect($cellCount)->toBe($expectedCells, "Expected the matrix to show only these ideas' rows, one cell per current member.\nPage text: {$text}");

    foreach ($titles as $i => $title) {
        $end = $positions[$i + 1] ?? strlen($text);
        $row = substr($text, $positions[$i] + strlen($title), $end - $positions[$i] - strlen($title));
        $expected = $rows[$title];

        preg_match_all(MATRIX_CELL, $row, $cells, PREG_SET_ORDER);
        $shown = [];
        foreach ($cells as [, $name, $vote]) {
            $shown[$name] = match (true) {
                strtolower($vote) === 'not voted' => null,
                str_starts_with($vote, 'Skip') => 'Skip',
                default => $vote,
            };
        }
        expect($shown)->toBe($expected['votes'], "Expected \"{$title}\" to show these members' votes, in column order. Row text: {$row}");

        $rest = (string) preg_replace(MATRIX_CELL, ' ', $row);
        preg_match_all('/\d+/', $rest, $numbers);
        expect(array_map('intval', $numbers[0]))->toBe([$expected['group score']], "Expected \"{$title}\" to show the group score {$expected['group score']}. Row text: {$row}");

        expect(str_contains($rest, 'Consensus'))->toBe($expected['consensus'], "Expected \"{$title}\" ".($expected['consensus'] ? 'to' : 'not to')." show Consensus. Row text: {$row}");

        preg_match_all('/\b(together|split|undecided)\b/i', $rest, $modes);
        expect(array_map('strtolower', $modes[1]))->toBe([$expected['mode']], "Expected \"{$title}\" to suggest {$expected['mode']}. Row text: {$row}");
    }

    return $this;
});

/**
 * The "Split ideas" section shows exactly these groups (in any order), each headed
 * "Name + Name: N idea(s)" with the names in column order, and listing these ideas.
 *
 * @param  array<string, list<string>>  $groups  "Alex + Owen" => idea titles
 */
expect()->extend('toShowSplitIdeas', function (array $groups) {
    /** @var Page $matrix */
    $matrix = $this->value;
    $text = $matrix->text();
    $section = substr($text, phrasePositions($text, 'Split ideas')[0]);

    preg_match_all('/(\p{L}+(?: \+ \p{L}+)+): (\d+) ideas?\b/u', $section, $headings, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $shown = [];
    foreach ($headings as $i => $heading) {
        $start = $heading[0][1] + strlen($heading[0][0]);
        $end = $headings[$i + 1][0][1] ?? strlen($section);
        $shown[$heading[1][0]] = ['count' => (int) $heading[2][0], 'ideas' => substr($section, $start, $end - $start)];
    }

    $expectedLabels = array_keys($groups);
    $shownLabels = array_keys($shown);
    sort($expectedLabels);
    sort($shownLabels);
    expect($shownLabels)->toBe($expectedLabels, "Expected exactly these split groups.\nSection text: {$section}");

    foreach ($groups as $label => $ideas) {
        expect($shown[$label]['count'])->toBe(count($ideas), "Expected \"{$label}\" to have ".count($ideas)." idea(s).\nSection text: {$section}");
        foreach ($ideas as $idea) {
            expect(substr_count($shown[$label]['ideas'], $idea))->toBe(1, "Expected \"{$idea}\" listed once under \"{$label}\".\nSection text: {$section}");
        }
    }

    return $this;
});

/*
 * --- Todos-and-dates plan ------------------------------------------------------------
 */

/**
 * The to-do list shows these to-dos, each exactly once, in this order. A to-do's row (from
 * its title to the next listed title) says "Overdue" (any case) only when it is overdue.
 *
 * @param  array<string, bool>  $todos  title => overdue, in list order
 */
expect()->extend('toShowToDos', function (array $todos) {
    /** @var Page $list */
    $list = $this->value;
    $text = $list->text();
    $titles = array_keys($todos);
    expectInOrder($text, ...$titles);

    $positions = phrasePositions($text, ...$titles);
    foreach ($titles as $i => $title) {
        $end = $positions[$i + 1] ?? strlen($text);
        $row = substr($text, $positions[$i], $end - $positions[$i]);
        expect(stripos($row, 'overdue') !== false)->toBe($todos[$title], "Expected \"{$title}\" ".($todos[$title] ? 'to' : 'not to')." be marked Overdue. Row text: {$row}");
    }

    return $this;
});

/** Relative days on the Dates page: "today", "in N day(s)", "N day(s) ago". */
const RELATIVE_DAY = '/(?<![\w-])(today|in \d+ days?|\d+ days? ago)(?![\w-])/';

/** Times of day with their timezone abbreviation, e.g. "7:00 PM CDT". */
const TIME_OF_DAY = '/(?<!\d)\d{1,2}:\d{2} [AP]M [A-Z]{2,5}\b/';

/**
 * The Dates page shows the upcoming events grouped under month headings ("July 2028"),
 * in this order, followed by the past events, in this order, inside a collapsed (closed)
 * section. Upcoming events are not in that section. Each event's row (from its title to
 * the next listed heading or title) contains every phrase given for it, shows exactly one
 * relative day and exactly the times of day given for it (none for all-day events).
 *
 * @param  array<string, array<string, list<string>>>  $upcoming  month => [title => phrases], in page order
 * @param  array<string, list<string>>  $past  title => phrases, in page order
 */
expect()->extend('toShowDates', function (array $upcoming, array $past = []) {
    /** @var Page $page */
    $page = $this->value;
    $text = $page->text();

    $rows = [];
    $order = [];
    foreach ($upcoming as $month => $events) {
        $order[] = $month;
        foreach ($events as $title => $phrases) {
            $order[] = $title;
            $rows[$title] = $phrases;
        }
    }
    foreach ($past as $title => $phrases) {
        $order[] = $title;
        $rows[$title] = $phrases;
    }
    expectInOrder($text, ...$order);

    $positions = array_combine($order, phrasePositions($text, ...$order));
    foreach ($rows as $title => $phrases) {
        $i = array_search($title, $order, true);
        $end = $positions[$order[$i + 1] ?? ''] ?? strlen($text);
        $row = substr($text, $positions[$title], $end - $positions[$title]);

        foreach ($phrases as $phrase) {
            expect(str_contains($row, $phrase))->toBeTrue("Expected \"{$title}\" to show \"{$phrase}\". Row text: {$row}");
        }

        preg_match_all(RELATIVE_DAY, $row, $relative);
        expect(count($relative[1]))->toBe(1, "Expected \"{$title}\" to show exactly one of today / in N days / N days ago. Row text: {$row}");
        expect($phrases)->toContain($relative[1][0]);

        preg_match_all(TIME_OF_DAY, $row, $times);
        expect($times[0])->toBe(array_values(array_filter($phrases, fn (string $p): bool => (bool) preg_match(TIME_OF_DAY, $p))), "Expected \"{$title}\" to show exactly these times of day. Row text: {$row}");
    }

    preg_match_all('#<details\b([^>]*)>(.*?)</details>#si', $page->html, $sections, PREG_SET_ORDER);
    $collapsed = implode(' ', array_map(
        fn (array $s): string => (new Page($s[2], $page->trip))->text(),
        array_filter($sections, fn (array $s): bool => ! preg_match('/\bopen\b/i', $s[1])),
    ));
    foreach (array_keys($past) as $title) {
        expect(str_contains($collapsed, $title))->toBeTrue("Expected the past event \"{$title}\" in a collapsed section.\nCollapsed text: {$collapsed}");
    }
    foreach (array_keys(array_merge(...array_values($upcoming))) as $title) {
        expect(str_contains($collapsed, $title))->toBeFalse("Expected the upcoming event \"{$title}\" not to be in a collapsed section.");
    }

    return $this;
});
