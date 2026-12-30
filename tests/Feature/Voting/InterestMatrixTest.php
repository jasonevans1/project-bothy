<?php

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Enums\VoteScore;
use App\Livewire\InterestMatrix;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->join = fn (string $name): Member => Member::factory()->for($this->trip)
        ->for(User::factory()->state(['name' => $name]))->create();
    $this->member = ($this->join)('Alex');
    $this->idea = fn (array $attributes = []): Idea => Idea::factory()->for($this->trip)
        ->for($this->member, 'creator')->create($attributes);
    $this->vote = fn (Idea $idea, int $score, ?Member $member = null) => IdeaVote::factory()->create([
        'idea_id' => $idea->id, 'member_id' => ($member ?? $this->member)->id, 'score' => $score,
    ]);
    $this->matrix = fn (array $query = []) => Livewire::withQueryParams($query)
        ->actingAs($this->member->user)
        ->test(InterestMatrix::class, ['trip' => $this->trip]);
    // Each body row's text without its cells: title, group score, consensus, mode.
    $this->summaries = function (array $query = []): array {
        preg_match_all('#<tr wire:key.*?</tr>#s', ($this->matrix)($query)->html(), $rows);

        return array_map(fn (string $row): string => trim((string) preg_replace('/\s+/', ' ', strip_tags(
            (string) preg_replace('#<td[^>]*data-cell.*?</td>#s', '', $row),
        ))), $rows[0]);
    };
});

test("AC10: the matrix shows ideas as rows and active members as columns, each cell showing the score's emoji and color, or a not-voted state", function () {
    $others = array_map($this->join, ['Priya', 'Owen', 'Nina', 'Lucy']);
    $castle = ($this->idea)(['title' => 'Edinburgh Castle']);
    ($this->vote)($castle, 3);
    foreach ([2, 1, 0] as $i => $score) {
        ($this->vote)($castle, $score, $others[$i]);
    }

    ($this->matrix)()
        ->assertSeeInOrder(['Alex', 'Priya', 'Owen', 'Nina', 'Lucy', 'Edinburgh Castle'])
        ->assertSeeHtml('href="'.route('trips.ideas.show', [$this->trip, $castle]).'"')
        ->assertSeeInOrder([
            VoteScore::MustDo->cellClass(), '⭐', 'Alex: Must do',
            VoteScore::Keen->cellClass(), '👍', 'Priya: Keen',
            VoteScore::HappyToGoAlong->cellClass(), '🤷', 'Owen: Happy to go along',
            VoteScore::Skip->cellClass(), '👎', 'Nina: Skip it',
            'border-dashed', 'Lucy: not voted',
        ], false);

    expect(array_map(fn (VoteScore $score): string => explode('-', $score->cellClass())[1], VoteScore::cases()))
        ->toBe(['red', 'amber', 'lime', 'green']);
});

test('AC11: the matrix shows group score, consensus and suggested mode for each idea', function () {
    $priya = ($this->join)('Priya');
    $owen = ($this->join)('Owen');
    $nina = ($this->join)('Nina');
    $all = [$this->member, $priya, $owen, $nina];
    $votes = fn (Idea $idea, array $scores) => array_map(
        fn (Member $member, int $score) => ($this->vote)($idea, $score, $member),
        array_slice($all, 0, count($scores)), $scores,
    );

    $votes(($this->idea)(['title' => 'Castle']), [3, 3, 2, 2]);
    $votes(($this->idea)(['title' => 'Golf']), [3, 2, 0, 0]);
    $votes(($this->idea)(['title' => 'Skye']), [3, 3, 2]);

    expect(($this->summaries)())->toBe([
        'Castle 10 Consensus Together',
        'Skye 8 Undecided',
        'Golf 5 Split',
    ]);
});

test('AC12: the matrix filters by category, region and status and sorts by group score', function () {
    $match = ['category' => IdeaCategory::Golf, 'region' => 'Fife', 'status' => IdeaStatus::Shortlisted];
    ($this->vote)(($this->idea)([...$match, 'title' => 'a low', 'created_at' => now()->subDays(3)]), 1);
    ($this->vote)(($this->idea)([...$match, 'title' => 'high', 'created_at' => now()->subDays(2)]), 3);
    ($this->idea)([...$match, 'title' => 'older tie', 'created_at' => now()->subDay()]);
    ($this->vote)(($this->idea)([...$match, 'title' => 'newer tie']), 0);
    ($this->idea)([...$match, 'title' => 'sight', 'category' => IdeaCategory::Sight]);
    ($this->idea)([...$match, 'title' => 'skye', 'region' => 'Skye']);
    ($this->idea)([...$match, 'title' => 'proposed', 'status' => IdeaStatus::Proposed]);

    $titles = fn ($matrix) => $matrix->viewData('ideas')->pluck('title')->all();
    $matrix = ($this->matrix)()->set('category', 'golf')->set('region', 'Fife')->set('status', 'shortlisted');

    expect($titles($matrix))->toBe(['high', 'a low', 'newer tie', 'older tie']);

    $matrix->set('sort', 'title');
    expect($titles($matrix))->toBe(['a low', 'high', 'newer tie', 'older tie']);

    $junk = ($this->matrix)(['category' => 'x', 'region' => 'x', 'status' => 'x', 'sort' => 'x']);
    $junk->assertSet('category', '')->assertSet('region', '')->assertSet('status', 'active')->assertSet('sort', 'score');
});

test("it leaves out removed members' columns and votes and passed ideas by default", function () {
    $sam = ($this->join)('Samwise');
    $castle = ($this->idea)(['title' => 'Castle']);
    ($this->vote)($castle, 2);
    ($this->vote)($castle, 0, $sam);
    ($this->idea)(['title' => 'Nessie', 'status' => IdeaStatus::Passed]);
    $sam->delete();

    ($this->matrix)()->assertDontSee('Samwise')->assertDontSee('Nessie');

    expect(($this->summaries)())->toBe(['Castle 2 Consensus Undecided']);
});

test('it shows no consensus or suggested mode for passed ideas when they are listed', function () {
    ($this->vote)(($this->idea)(['title' => 'Nessie', 'status' => IdeaStatus::Passed]), 3);

    expect(($this->summaries)(['status' => 'all']))->toBe(['Nessie 3'])
        ->and(($this->summaries)(['status' => 'passed']))->toBe(['Nessie 3']);
});

test('it returns 403 to a user who is not on the trip and shows a Matrix link in the header', function () {
    $url = route('trips.matrix', $this->trip);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    Livewire::actingAs(User::factory()->create())->test(InterestMatrix::class, ['trip' => $this->trip])->assertForbidden();

    $this->actingAs($this->member->user)->get($url)->assertOk()
        ->assertSeeInOrder(['>Ideas</a>', 'href="'.$url.'" aria-current="page">Matrix</a>'], false);
});

test('it loads the matrix in a fixed number of queries', function () {
    $members = [$this->member, ($this->join)('Priya'), ($this->join)('Owen')];
    $add = function (int $count) use ($members) {
        foreach (range(1, $count) as $i) {
            $idea = ($this->idea)();
            array_map(fn (Member $member) => ($this->vote)($idea, 2, $member), $members);
        }
    };
    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ($this->matrix)();

        return count(DB::getQueryLog());
    };

    $add(2);
    ($this->matrix)(); // the first load also warms what the user caches
    $few = $queries->call($this);
    $add(6);

    expect($queries->call($this))->toBe($few);
});
