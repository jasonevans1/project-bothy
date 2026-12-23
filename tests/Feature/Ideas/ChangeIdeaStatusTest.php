<?php

use App\Actions\ChangeIdeaStatus;
use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Member;

test('it records who decided and when on moving to planned or passed', function (IdeaStatus $to) {
    $this->freezeSecond();
    $idea = Idea::factory()->create();
    $by = Member::factory()->for($idea->trip)->create();

    app(ChangeIdeaStatus::class)->handle($idea, $by, $to);

    expect($idea->status)->toBe($to);
    $saved = $idea->fresh();
    expect($saved->status)->toBe($to)
        ->and($saved->decided_by)->toBe($by->id)
        ->and($saved->decided_at->equalTo(now()))->toBeTrue();
})->with([IdeaStatus::Planned, IdeaStatus::Passed]);

test('it records the decision on moving to booked only when there is none', function () {
    $this->freezeSecond();
    $trip = Idea::factory()->create()->trip;
    [$first, $by] = Member::factory()->count(2)->for($trip)->create();
    $undecided = Idea::factory()->for($trip)->create();
    $decided = Idea::factory()->for($trip)->create();
    app(ChangeIdeaStatus::class)->handle($decided, $first, IdeaStatus::Planned);
    $decidedAt = now();
    $this->travel(1)->days();

    app(ChangeIdeaStatus::class)->handle($undecided, $by, IdeaStatus::Booked);
    app(ChangeIdeaStatus::class)->handle($decided, $by, IdeaStatus::Booked);

    expect($undecided->fresh()->decided_by)->toBe($by->id)
        ->and($undecided->fresh()->decided_at->equalTo(now()))->toBeTrue()
        ->and($decided->fresh()->decided_by)->toBe($first->id)
        ->and($decided->fresh()->decided_at->equalTo($decidedAt))->toBeTrue();
});

test('it clears the decision on moving back to proposed or shortlisted', function (IdeaStatus $to) {
    $idea = Idea::factory()->create();
    $by = Member::factory()->for($idea->trip)->create();
    app(ChangeIdeaStatus::class)->handle($idea, $by, IdeaStatus::Planned);

    app(ChangeIdeaStatus::class)->handle($idea, $by, $to);

    expect($idea->fresh()->decided_by)->toBeNull()
        ->and($idea->fresh()->decided_at)->toBeNull();
})->with([IdeaStatus::Proposed, IdeaStatus::Shortlisted]);

test('it allows any status to change to any other', function () {
    $idea = Idea::factory()->create();
    $by = Member::factory()->for($idea->trip)->create();

    foreach (IdeaStatus::cases() as $from) {
        foreach (IdeaStatus::cases() as $to) {
            $idea->status = $from;
            $idea->save();

            app(ChangeIdeaStatus::class)->handle($idea, $by, $to);

            expect($idea->fresh()->status)->toBe($to);
        }
    }
});

test('it writes an idea status changed activity with the title, from and to, linked to the idea', function () {
    $idea = Idea::factory()->create();
    $by = Member::factory()->for($idea->trip)->create();

    app(ChangeIdeaStatus::class)->handle($idea, $by, IdeaStatus::Shortlisted);

    $activity = $idea->trip->activities()->sole();
    expect($activity->type)->toBe(ActivityType::IdeaStatusChanged)
        ->and($activity->member_id)->toBe($by->id)
        ->and($activity->subject_type)->toBe('idea')
        ->and($activity->subject_id)->toBe($idea->id)
        ->and($activity->meta)->toEqual(['title' => $idea->title, 'from' => 'proposed', 'to' => 'shortlisted']);
});

test('it does nothing when the status is unchanged', function () {
    $idea = Idea::factory()->create(['status' => IdeaStatus::Planned]);
    $by = Member::factory()->for($idea->trip)->create();

    app(ChangeIdeaStatus::class)->handle($idea, $by, IdeaStatus::Planned);

    expect($idea->fresh()->decided_by)->toBeNull()
        ->and($idea->fresh()->decided_at)->toBeNull()
        ->and($idea->trip->activities()->count())->toBe(0);
});
