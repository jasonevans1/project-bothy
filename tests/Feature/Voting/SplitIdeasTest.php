<?php

use App\Enums\IdeaStatus;
use App\Livewire\InterestMatrix;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->join = fn (string $name): Member => Member::factory()->for($this->trip)
        ->for(User::factory()->state(['name' => $name]))->create();
    $this->member = ($this->join)('Alex Smith');
    $this->idea = fn (array $attributes = []): Idea => Idea::factory()->for($this->trip)
        ->for($this->member, 'creator')->create($attributes);
    $this->matrix = fn (array $query = []) => Livewire::withQueryParams($query)
        ->actingAs($this->member->user)
        ->test(InterestMatrix::class, ['trip' => $this->trip]);
});

test('AC13: the matrix header shows member initials with full names for screen readers and keeps the idea column sticky', function () {
    ($this->idea)(['title' => 'Castle']);

    $html = ($this->matrix)()->html();

    expect($html)->toMatch('#<div class="[^"]*overflow-x-auto#')
        ->toMatch('#<th[^>]*title="Alex Smith"[^>]*>\s*<span class="[^"]*rounded-full[^"]*" aria-hidden="true"></span>\s*<span aria-hidden="true">AS</span>\s*<span class="sr-only">Alex Smith</span>#')
        // The "Idea" header and each row's title cell.
        ->and(preg_match_all('#<th[^>]*class="[^"]*sticky left-0 z-10[^"]* bg-zinc-50 [^"]*dark:bg-#', $html))->toBe(2);
});

test('AC14: split ideas are listed grouped by their interested group, such as "Alex + Owen: 3 ideas"', function () {
    $members = [$this->member, ...array_map($this->join, ['Priya', 'Owen', 'Nina'])];
    $split = function (string $title, array $scores, array $attributes = []) use ($members): Idea {
        $idea = ($this->idea)(['title' => $title, ...$attributes]);
        foreach ($scores as $i => $score) {
            IdeaVote::factory()->create(['idea_id' => $idea->id, 'member_id' => $members[$i]->id, 'score' => $score]);
        }

        return $idea;
    };
    // Scores in column order: Alex, Priya, Owen, Nina.
    $split('Harbour cruise', [0, 3, 0, 2]);
    $links = array_map(fn (string $title): Idea => $split($title, [3, 0, 2, 0]), ['Golf A', 'Golf B', 'Golf C']);
    $split('Everyone', [3, 3, 3, 3]);
    $split('Dropped', [3, 0, 3, 0], ['status' => IdeaStatus::Passed]);

    $matrix = ($this->matrix)(['status' => 'all', 'sort' => 'title']);
    $section = strstr($matrix->html(), 'Split ideas');

    $matrix->assertSeeInOrder(['Split ideas', 'Alex Smith + Owen: 3 ideas', 'Golf A', 'Golf B', 'Golf C', 'Priya + Nina: 1 idea', 'Harbour cruise']);
    expect($section)->not->toContain('Everyone')->not->toContain('Dropped')
        ->toContain('href="'.route('trips.ideas.show', [$this->trip, $links[0]]).'"');
});

test('it hides the split ideas section when nothing is split', function () {
    ($this->idea)(['title' => 'Castle']);

    ($this->matrix)()->assertDontSee('Split ideas');
});

test("it builds initials from the member's name", function (string $name, string $initials) {
    expect(($this->join)($name)->initials())->toBe($initials);
})->with([
    ['Priya Patel', 'PP'],
    ['owen', 'O'],
    ['  élodie  de  la Tour ', 'ÉD'],
    ['', '?'],
]);
