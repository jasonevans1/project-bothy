<?php

use App\Enums\MemberRole;
use App\Models\Idea;
use App\Models\Invite;
use App\Models\Member;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionTripSeeder;

test('the dev seed creates five members and ideas with the agreed votes', function () {
    $this->seed(DatabaseSeeder::class);

    $scores = fn (string $title) => Idea::where('title', $title)->sole()
        ->votes()->orderBy('member_id')->pluck('score')->all();

    expect(Member::count())->toBe(5)
        ->and(Idea::count())->toBe(10)
        ->and(Todo::where('title', 'Check passport expiry date')->distinct()->count('assignee_id'))->toBe(5)
        ->and($scores('Edinburgh Castle'))->each->toBeGreaterThanOrEqual(2)
        ->and($scores('Edinburgh Castle'))->toHaveCount(5)
        ->and($scores('Old Course'))->toBe([3, 0, 3, 0, 0])
        ->and($scores('Kingsbarns'))->toBe([3, 0, 3, 0, 0]);
});

test('the production seed creates only the organizer and no invites', function () {
    config(['app.organizer_email' => 'Organizer@example.test']);

    $this->seed(ProductionTripSeeder::class);

    $trip = Trip::sole();
    expect(User::sole()->email)->toBe('organizer@example.test')
        ->and(Member::sole()->role)->toBe(MemberRole::Organizer)
        ->and($trip->timezone)->toBe('Europe/London')
        ->and($trip->planning_timezone)->toBe('America/Chicago')
        ->and($trip->starts_on)->toBeNull()
        ->and($trip->statusBlocks()->count())->toBe(6)
        ->and($trip->events()->count())->toBe(4)
        ->and($trip->todos()->count())->toBe(4)
        ->and(Idea::count())->toBe(0)
        ->and(Invite::count())->toBe(0);
});

test('running the production seed again leaves edits alone', function () {
    config(['app.organizer_email' => 'organizer@example.test']);
    $this->seed(ProductionTripSeeder::class);
    $trip = Trip::sole();
    $trip->update(['name' => 'Renamed']);
    $trip->todos()->delete();

    $this->seed(ProductionTripSeeder::class);

    expect(Trip::sole()->name)->toBe('Renamed')->and(Todo::count())->toBe(0);
});

test('the production seed refuses to run without an organizer email', function () {
    config(['app.organizer_email' => null]);

    $this->seed(ProductionTripSeeder::class);
})->throws(RuntimeException::class, 'ORGANIZER_EMAIL');
