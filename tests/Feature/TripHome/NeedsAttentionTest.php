<?php

use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Models\Event;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use App\Models\Trip;
use App\Support\NeedsAttention;

beforeEach(function () {
    $this->travelTo('2028-06-01 12:00:00');
    $this->trip = Trip::factory()->create(['starts_on' => '2028-07-17', 'timezone' => 'Europe/London', 'planning_timezone' => 'Europe/London']);
    $this->member = Member::factory()->for($this->trip)->create();
});

it('counts ideas the member has not voted on, ignoring passed and deleted ideas', function () {
    Idea::factory()->for($this->trip)->count(2)->create();
    Idea::factory()->for($this->trip)->create(['status' => IdeaStatus::Passed]);
    Idea::factory()->for($this->trip)->create()->delete();
    IdeaVote::factory()->create(['idea_id' => Idea::factory()->for($this->trip), 'member_id' => $this->member->id, 'score' => 2]);

    expect((new NeedsAttention($this->member))->unvotedIdeas())->toBe(2);
});

it('counts a skip vote as voted', function () {
    IdeaVote::factory()->create(['idea_id' => Idea::factory()->for($this->trip), 'member_id' => $this->member->id, 'score' => 0]);

    expect((new NeedsAttention($this->member))->unvotedIdeas())->toBe(0);
});

it('lists the member\'s open to-dos that are overdue or due within 14 days', function () {
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'title' => 'Later', 'due_on' => '2028-06-10']);
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'title' => 'Overdue', 'due_on' => '2028-05-28']);
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'title' => 'Far', 'due_on' => '2028-06-20']);

    expect((new NeedsAttention($this->member))->todos()->pluck('title')->all())->toBe(['Overdue', 'Later']);
});

it('leaves out done to-dos and other people\'s to-dos', function () {
    $other = Member::factory()->for($this->trip)->create();
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'due_on' => '2028-06-02', 'done_at' => now()]);
    Todo::factory()->for($this->trip)->create(['assignee_id' => $other->id, 'due_on' => '2028-06-02']);

    expect((new NeedsAttention($this->member))->todos())->toBeEmpty();
});

it('lists deadline and window events from today through the next 30 days', function () {
    foreach ([['deadline', 'B', '2028-06-10'], ['window', 'A', '2028-06-01'], ['meeting', 'M', '2028-06-05'], ['deadline', 'Past', '2028-05-31']] as [$type, $title, $date]) {
        Event::factory()->for($this->trip)->create(['type' => EventType::from($type), 'title' => $title, 'date' => $date]);
    }

    expect((new NeedsAttention($this->member))->events()->pluck('title')->all())->toBe(['A', 'B']);
});

it('ignores other trips\' ideas, to-dos and events', function () {
    $other = Trip::factory()->create();
    Idea::factory()->for($other)->create();
    Todo::factory()->for($other)->create(['assignee_id' => $this->member->id, 'due_on' => '2028-06-02']);
    Event::factory()->for($other)->create(['date' => '2028-06-02']);
    $needs = new NeedsAttention($this->member);

    expect($needs->unvotedIdeas())->toBe(0)->and($needs->todos())->toBeEmpty()->and($needs->events())->toBeEmpty();
});

it('includes a to-do due exactly 14 days out and an event exactly 30 days out, and excludes the day after', function () {
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'title' => 'In', 'due_on' => '2028-06-15']);
    Todo::factory()->for($this->trip)->create(['assignee_id' => $this->member->id, 'title' => 'Out', 'due_on' => '2028-06-16']);
    Event::factory()->for($this->trip)->create(['title' => 'In', 'date' => '2028-07-01']);
    Event::factory()->for($this->trip)->create(['title' => 'Out', 'date' => '2028-07-02']);
    $needs = new NeedsAttention($this->member);

    expect($needs->todos()->pluck('title')->all())->toBe(['In'])->and($needs->events()->pluck('title')->all())->toBe(['In']);
});

it('lists undated to-dos after dated ones, and unassigned to-dos last', function () {
    Todo::factory()->for($this->trip)->create(['title' => 'Unassigned soon', 'due_on' => '2028-06-02']);
    Todo::factory()->for($this->trip)->create(['title' => 'Unassigned far', 'due_on' => '2028-07-02']);
    Todo::factory()->for($this->trip)->create(['title' => 'Mine undated', 'assignee_id' => $this->member->id]);
    Todo::factory()->for($this->trip)->create(['title' => 'Mine dated', 'assignee_id' => $this->member->id, 'due_on' => '2028-06-10']);

    expect((new NeedsAttention($this->member))->todos()->pluck('title')->all())->toBe(['Mine dated', 'Mine undated', 'Unassigned soon']);
});

it('tells organizers about planning items whose linked to-dos are all done', function () {
    $organizer = Member::factory()->organizer()->for($this->trip)->create();
    $block = fn (string $title, array $doneAt, string $status = 'in_progress') => tap(
        StatusBlock::factory()->for($this->trip)->create(['title' => $title, 'status' => $status]),
        fn (StatusBlock $block) => collect($doneAt)->each(fn ($at) => Todo::factory()->for($this->trip)->create(['status_block_id' => $block->id, 'done_at' => $at])),
    );
    $block('Settled', [now(), now()]);
    $block('Half done', [now(), null]);
    $block('No to-dos', []);
    $block('Already done', [now()], 'done');

    expect((new NeedsAttention($organizer))->settledBlocks()->pluck('title')->all())->toBe(['Settled'])
        ->and((new NeedsAttention($this->member))->settledBlocks())->toBeEmpty();
});
