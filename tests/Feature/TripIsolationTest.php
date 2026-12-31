<?php

use App\Enums\EventType;
use App\Enums\IdeaStatus;
use App\Models\Comment;
use App\Models\Event;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Every policy ability, as "ability on target" => gate arguments, against content
 * created by $author. New abilities belong here.
 *
 * @return array<string, array{string, mixed}>
 */
function abilities(Member $author): array
{
    $trip = $author->trip;
    $own = ['trip_id' => $trip->id, 'created_by' => $author->id];
    $idea = Idea::factory()->create($own);
    $comment = Comment::factory()->create(['idea_id' => $idea->id, 'member_id' => $author->id]);
    $todo = Todo::factory()->create($own);
    $deadline = Event::factory()->create($own);
    $personal = Event::factory()->personal($author)->create();
    $block = StatusBlock::factory()->for($trip)->create();

    return [
        'view trip' => ['view', $trip],
        'update trip' => ['update', $trip],
        'update member' => ['update', $author],
        'delete member' => ['delete', $author],
        'create block' => ['create', [StatusBlock::class, $trip]],
        'update block' => ['update', $block],
        'delete block' => ['delete', $block],
        'view idea' => ['view', $idea],
        'create idea' => ['create', [Idea::class, $trip]],
        'update idea' => ['update', $idea],
        'delete idea' => ['delete', $idea],
        'changeStatus idea' => ['changeStatus', $idea],
        'comment idea' => ['comment', $idea],
        'vote idea' => ['vote', $idea],
        'update comment' => ['update', $comment],
        'delete comment' => ['delete', $comment],
        'create deadline' => ['create', [Event::class, $trip, EventType::Deadline]],
        'create personal' => ['create', [Event::class, $trip, EventType::Personal]],
        'view deadline' => ['view', $deadline],
        'update deadline' => ['update', $deadline],
        'delete deadline' => ['delete', $deadline],
        'view personal' => ['view', $personal],
        'update personal' => ['update', $personal],
        'delete personal' => ['delete', $personal],
        'view todo' => ['view', $todo],
        'create todo' => ['create', [Todo::class, $trip]],
        'toggle todo' => ['toggle', $todo],
        'claim todo' => ['claim', $todo],
        'update todo' => ['update', $todo],
        'delete todo' => ['delete', $todo],
    ];
}

/** @return list<string> */
function allowedFor(User $user, Member $author): array
{
    return collect(abilities($author))
        ->filter(fn (array $check) => $user->can(...$check))
        ->keys()->all();
}

const ANY_MEMBER = [
    'view trip', 'view idea', 'create idea', 'comment idea', 'vote idea', 'create personal',
    'view deadline', 'view personal', 'view todo', 'create todo', 'toggle todo', 'claim todo',
];

test('the ability list covers every policy method', function () {
    $checked = collect(abilities(Member::factory()->create()))
        ->map(function (array $check) {
            $target = is_array($check[1]) ? $check[1][0] : $check[1]::class;

            return class_basename($target).'.'.$check[0];
        })->unique()->sort()->values()->all();

    $declared = collect(glob(app_path('Policies/*.php')))
        ->flatMap(function (string $file) {
            $policy = basename($file, '.php');

            return collect((new ReflectionClass("App\\Policies\\{$policy}"))->getMethods(ReflectionMethod::IS_PUBLIC))
                ->map(fn (ReflectionMethod $method) => str_replace('Policy', '', $policy).'.'.$method->getName());
        })->sort()->values()->all();

    expect($checked)->toBe($declared);
});

test('outsiders can do nothing on a trip', function (Closure $outsider) {
    $author = Member::factory()->create();

    expect(allowedFor($outsider($author), $author))->toBe([]);
})->with([
    'user with no trips' => [fn () => User::factory()->create()],
    'member of another trip' => [fn () => Member::factory()->create()->user],
    'organizer of another trip' => [fn () => Member::factory()->organizer()->create()->user],
    'removed member' => [function (Member $author) {
        $removed = Member::factory()->for($author->trip)->create();
        $removed->delete();

        return $removed->user;
    }],
    'removed organizer' => [function (Member $author) {
        $removed = Member::factory()->organizer()->for($author->trip)->create();
        $removed->delete();

        return $removed->user;
    }],
]);

test('a removed author loses access to their own content', function () {
    $author = Member::factory()->create();
    $checks = abilities($author);
    $author->delete();
    $user = $author->user->fresh();

    expect(collect($checks)->filter(fn (array $check) => $user->can(...$check))->keys()->all())->toBe([]);
});

test('a member can use the trip but not change what others made', function () {
    $author = Member::factory()->create();
    $member = Member::factory()->for($author->trip)->create();

    expect(allowedFor($member->user, $author))->toEqualCanonicalizing(ANY_MEMBER);
});

test('a member can change their own content', function () {
    $author = Member::factory()->create();

    expect(allowedFor($author->user, $author))->toEqualCanonicalizing([
        ...ANY_MEMBER, 'update member', 'update idea', 'delete idea', 'update comment', 'delete comment',
        'update personal', 'delete personal', 'update todo', 'delete todo',
    ]);
});

test('an organizer can do everything except edit a member profile or comment', function () {
    $author = Member::factory()->create();
    $organizer = Member::factory()->organizer()->for($author->trip)->create();

    expect(array_values(array_diff(array_keys(abilities($author)), allowedFor($organizer->user, $author))))
        ->toBe(['update member', 'update comment']);
});

test('an organizer cannot remove themselves', function () {
    $organizer = Member::factory()->organizer()->create();

    expect($organizer->user->can('delete', $organizer))->toBeFalse();
});

test('a to-do assignee can edit it', function () {
    $todo = Todo::factory()->create();
    $assignee = Member::factory()->for($todo->trip)->create();
    $todo->assignee()->associate($assignee)->save();

    expect($assignee->user->can('update', $todo))->toBeTrue();
});

test('nobody can vote on a passed idea', function () {
    $organizer = Member::factory()->organizer()->create();
    $idea = Idea::factory()->for($organizer->trip)->create(['status' => IdeaStatus::Passed]);

    expect($organizer->user->can('vote', $idea))->toBeFalse();
});

test('comments on a deleted idea are locked', function () {
    $author = Member::factory()->create();
    $comment = Comment::factory()->for(Idea::factory()->for($author->trip))->for($author)->create();
    $comment->idea->delete();

    expect($author->user->can('update', $comment->fresh()))->toBeFalse();
});

test('being in two trips keeps the roles separate', function () {
    $user = User::factory()->create();
    Member::factory()->organizer()->for($user)->create();
    $author = Member::factory()->create();
    Member::factory()->for($author->trip)->for($user)->create();

    expect(allowedFor($user, $author))->toEqualCanonicalizing(ANY_MEMBER);
});

test('trip queries only return that trip\'s records', function () {
    $mine = Member::factory()->create();
    $theirs = Member::factory()->create();
    abilities($mine);
    abilities($theirs);

    expect($mine->user->trips()->pluck('trips.id')->all())->toBe([$mine->trip_id]);

    foreach (['members', 'statusBlocks', 'ideas', 'events', 'todos'] as $relation) {
        expect($mine->trip->{$relation}()->pluck('trip_id')->unique()->all())->toBe([$mine->trip_id]);
    }
});

test('a removed member no longer sees the trip in their list', function () {
    $member = Member::factory()->create();
    $member->delete();

    expect($member->user->trips()->count())->toBe(0);
});

test('mass assignment cannot move a record to another trip or forge its author', function (string $model) {
    $record = $model::factory()->create();
    $before = $record->fresh()->getAttributes();
    $other = Trip::factory()->create();

    $record->update(['trip_id' => $other->id, 'created_by' => 999, 'role' => 'organizer']);

    expect($record->fresh()->only(['trip_id', 'created_by', 'role']))
        ->toBe($model::make()->forceFill($before)->only(['trip_id', 'created_by', 'role']));
})->with([Member::class, Idea::class, Event::class, Todo::class, StatusBlock::class]);

test('a member has one vote per idea', function () {
    $vote = IdeaVote::factory()->create();

    IdeaVote::factory()->create(['idea_id' => $vote->idea_id, 'member_id' => $vote->member_id]);
})->throws(UniqueConstraintViolationException::class);

test('a passwordless user can be logged in and remembered', function () {
    $user = User::factory()->create();

    auth()->login($user, remember: true);

    expect(auth()->id())->toBe($user->id)
        ->and(Schema::hasColumn('users', 'password'))->toBeFalse()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse();
});
