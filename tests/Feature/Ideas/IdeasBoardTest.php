<?php

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Livewire\IdeasBoard;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use Livewire\Livewire;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
    $this->idea = fn (array $attributes = []): Idea => Idea::factory()->for($this->trip)->create($attributes);
    $this->vote = fn (Idea $idea, int $score, ?Member $member = null) => IdeaVote::factory()->create([
        'idea_id' => $idea->id, 'member_id' => ($member ?? $this->member)->id, 'score' => $score,
    ]);
    $this->board = fn (array $query = []) => Livewire::withQueryParams($query)
        ->actingAs($this->member->user)
        ->test(IdeasBoard::class, ['trip' => $this->trip]);
});

test("AC9: the board shows each idea's photo, title, category icon and label, region, cost per person, group score and my vote", function () {
    $other = Member::factory()->for($this->trip)->create();
    $skye = ($this->idea)([
        'title' => 'Skye trip', 'category' => IdeaCategory::DayTrip, 'region' => 'Highlands',
        'image_path' => 'ideas/skye.jpg', 'est_cost_pp_minor' => 4550, 'currency' => 'GBP',
    ]);
    ($this->vote)($skye, 2);
    ($this->vote)($skye, 3, $other);

    ($this->board)()
        ->assertSeeHtml(['src="'.$skye->photoUrl().'"', 'alt="Skye trip"', 'loading="lazy"'])
        ->assertSeeHtml('href="'.route('trips.ideas.show', [$this->trip, $skye]).'"')
        ->assertSeeHtml('href="'.route('trips.ideas.create', $this->trip).'"')
        ->assertSeeHtml('data-flux-icon')
        ->assertSeeVisible('Skye trip Day trip · Highlands · £45.50 pp Group score 5')
        ->assertSeeHtml('aria-pressed="true" aria-label="Keen"');

    $skye->votes()->where('member_id', $this->member->id)->delete();

    ($this->board)()->assertDontSeeHtml('aria-pressed="true"');
});

test('AC10: category, region, status and not-voted-by-me filters combine and status defaults to everything except passed', function () {
    $match = ['category' => IdeaCategory::Golf, 'region' => 'Fife', 'status' => IdeaStatus::Shortlisted];
    ($this->idea)([...$match, 'title' => 'match']);
    ($this->vote)(($this->idea)([...$match, 'title' => 'voted']), 0);
    ($this->idea)([...$match, 'title' => 'sight', 'category' => IdeaCategory::Sight]);
    ($this->idea)([...$match, 'title' => 'skye', 'region' => 'Skye']);
    ($this->idea)([...$match, 'title' => 'proposed', 'status' => IdeaStatus::Proposed]);
    ($this->idea)([...$match, 'title' => 'passed', 'status' => IdeaStatus::Passed]);

    $titles = fn ($board) => $board->viewData('ideas')->pluck('title')->sort()->values()->all();
    $board = ($this->board)();

    expect($titles($board))->toBe(['match', 'proposed', 'sight', 'skye', 'voted']);

    $board->set('category', 'golf')->set('region', 'Fife')->set('status', 'shortlisted')->set('filter', 'not-voted');
    expect($titles($board))->toBe(['match']);

    $board->set('status', 'passed');
    expect($titles($board))->toBe(['passed']);

    $board->set('status', 'all');
    expect($titles($board))->toBe(['match', 'passed', 'proposed']);

    $board->assertSeeHtml(['wire:model.live="category"', 'wire:model.live="region"', 'wire:model.live="status"', 'wire:model.live="filter"']);
});

test('AC11: ideas sort by group score by default, or by newest or title', function () {
    $this->travelTo(now()->subDays(3));
    $castle = ($this->idea)(['title' => 'Castle']);
    $this->travel(1)->days();
    $abbey = ($this->idea)(['title' => 'Abbey']);
    $this->travel(1)->days();
    $distillery = ($this->idea)(['title' => 'Distillery']);
    $this->travel(1)->days();
    // Skipped (score 0) ties with no votes, so newest decides.
    $bridge = ($this->idea)(['title' => 'Bridge']);
    ($this->vote)($castle, 3);
    ($this->vote)($abbey, 0);
    ($this->vote)($distillery, 1);

    $titles = fn ($board) => $board->viewData('ideas')->pluck('title')->all();
    $board = ($this->board)();

    expect($titles($board))->toBe(['Castle', 'Distillery', 'Bridge', 'Abbey']);
    expect($titles($board->set('sort', 'newest')))->toBe(['Bridge', 'Distillery', 'Abbey', 'Castle']);
    expect($titles($board->set('sort', 'title')))->toBe(['Abbey', 'Bridge', 'Castle', 'Distillery']);

    $board->assertSeeHtml('wire:model.live="sort"');
});

it('keeps the not-voted link from the trip home working with its heading', function () {
    ($this->vote)(($this->idea)(['title' => 'Already scored']), 2);
    ($this->idea)(['title' => 'Waiting for me']);

    ($this->board)(['filter' => 'not-voted'])
        ->assertSee("Ideas you haven't voted on")
        ->assertSee('Waiting for me')
        ->assertDontSee('Already scored');

    ($this->board)()->assertDontSee("Ideas you haven't voted on")->assertSee('Already scored');
});

it('does not show deleted ideas or ideas from other trips', function () {
    ($this->idea)(['title' => 'Kept', 'region' => 'Fife']);
    ($this->idea)(['title' => 'Binned', 'region' => 'Binned region'])->delete();
    Idea::factory()->create(['title' => 'Elsewhere', 'region' => 'Other region']);

    ($this->board)(['status' => 'all'])
        ->assertSee('Kept')
        ->assertDontSee(['Binned', 'Elsewhere', 'Binned region', 'Other region']);
});

it('falls back to defaults for unknown filter and sort values', function () {
    ($this->idea)(['title' => 'Shown', 'region' => 'Fife']);
    ($this->idea)(['title' => 'Hidden', 'status' => IdeaStatus::Passed]);

    ($this->board)(['filter' => 'x', 'category' => 'x', 'region' => 'x', 'status' => 'x', 'sort' => 'x'])
        ->assertSet('filter', '')
        ->assertSet('category', '')
        ->assertSet('region', '')
        ->assertSet('status', 'active')
        ->assertSet('sort', 'score')
        ->assertSee('Shown')
        ->assertDontSee('Hidden');

    $this->actingAs($this->member->user)
        ->get(route('trips.ideas', [$this->trip, 'status' => ['x'], 'sort' => ['x']]))
        ->assertOk();
});
