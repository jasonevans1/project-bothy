<?php

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\Trip;
use App\Support\NeedsAttention;

beforeEach(function () {
    $this->trip = Trip::factory()->create();
    $this->member = Member::factory()->for($this->trip)->create();
});

it('scopes ideas to those the given member has not voted on', function () {
    $other = Member::factory()->for($this->trip)->create();
    [$voted, $unvoted] = Idea::factory()->for($this->trip)->count(2)->create();
    IdeaVote::factory()->create(['idea_id' => $voted->id, 'member_id' => $this->member->id]);
    IdeaVote::factory()->create(['idea_id' => $unvoted->id, 'member_id' => $other->id]);

    expect(Idea::notVotedBy($this->member)->pluck('id')->all())->toBe([$unvoted->id]);
});

it('counts unvoted ideas on the trip home with the same scope, excluding passed ideas', function () {
    [$voted] = Idea::factory()->for($this->trip)->count(3)->create();
    Idea::factory()->for($this->trip)->create(['status' => IdeaStatus::Passed]);
    IdeaVote::factory()->create(['idea_id' => $voted->id, 'member_id' => $this->member->id]);

    expect((new NeedsAttention($this->member))->unvotedIdeas())->toBe(2);
});

it('sums the group score from votes of current members only', function () {
    $idea = Idea::factory()->for($this->trip)->create();
    $other = Member::factory()->for($this->trip)->create();
    $removed = Member::factory()->for($this->trip)->create();
    foreach ([[$this->member, 3], [$other, 2], [$removed, 3]] as [$member, $score]) {
        IdeaVote::factory()->create(['idea_id' => $idea->id, 'member_id' => $member->id, 'score' => $score]);
    }
    $removed->delete();

    expect(Idea::withGroupScore()->sole()->group_score)->toBe(5);
});

it('gives a group score of 0 to an idea with no votes', function () {
    Idea::factory()->for($this->trip)->create();

    expect(Idea::withGroupScore()->sole()->group_score)->toBe(0);
});

it('lists only votes from current members', function () {
    $idea = Idea::factory()->for($this->trip)->create();
    $removed = Member::factory()->for($this->trip)->create();
    $kept = IdeaVote::factory()->create(['idea_id' => $idea->id, 'member_id' => $this->member->id]);
    IdeaVote::factory()->create(['idea_id' => $idea->id, 'member_id' => $removed->id]);
    $removed->delete();

    expect($idea->votes()->fromCurrentMembers()->pluck('id')->all())->toBe([$kept->id]);
});

it('builds the photo url from the photos disk and formats the cost per person', function () {
    config(['filesystems.photos' => 'cdn', 'filesystems.disks.cdn' => ['driver' => 'local', 'root' => storage_path('framework/testing/cdn'), 'url' => 'https://cdn.example.test']]);

    expect((new Idea(['image_path' => 'ideas/a.jpg']))->photoUrl())->toBe('https://cdn.example.test/ideas/a.jpg')
        ->and((new Idea)->photoUrl())->toBeNull()
        ->and((new Idea(['est_cost_pp_minor' => 4550, 'currency' => 'GBP']))->costLabel())->toBe('£45.50 pp')
        ->and((new Idea(['est_cost_pp_minor' => 2000, 'currency' => 'EUR']))->costLabel())->toBe('€20 pp')
        ->and((new Idea(['est_cost_pp_minor' => 1000, 'currency' => 'USD']))->costLabel())->toBe('$10 pp')
        ->and((new Idea)->costLabel())->toBeNull()
        ->and((new Idea(['est_cost_pp_minor' => 2000, 'currency' => 'EUR']))->cost())->toBe('€20');
});

it('labels a link with its site', function (?string $url, ?string $label) {
    expect((new Idea(['url' => $url]))->linkLabel())->toBe($label);
})->with([
    ['https://www.standrews.com/play?x=1', 'standrews.com'],
    ['not a url', 'not a url'],
    [null, null],
]);

it('gives every idea status and category a human label', function () {
    $labels = fn (array $cases) => array_map(fn ($case) => $case->label(), $cases);

    expect($labels(IdeaStatus::cases()))->toBe(['Proposed', 'Shortlisted', 'Planned', 'Booked', 'Passed'])
        ->and($labels(IdeaCategory::cases()))->toBe(['Sight', 'Activity', 'Restaurant', 'Tour', 'Golf', 'Day trip', 'Distillery', 'Shopping', 'Other']);
});

it('gives every idea category an icon name', function () {
    foreach (IdeaCategory::cases() as $category) {
        expect(base_path("vendor/livewire/flux/stubs/resources/views/flux/icon/{$category->icon()}.blade.php"))->toBeFile();
    }
});
