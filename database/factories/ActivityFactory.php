<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use App\Models\Activity;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'member_id' => fn (array $attributes) => Member::factory()->state(['trip_id' => $attributes['trip_id']]),
            'type' => ActivityType::MemberJoined,
        ];
    }

    public function ideaAdded(string $title = 'Old Course tee time'): static
    {
        return $this->state(['type' => ActivityType::IdeaAdded, 'meta' => ['title' => $title]]);
    }

    public function ideaStatusChanged(string $title = 'Old Course tee time', IdeaStatus $to = IdeaStatus::Planned): static
    {
        return $this->state(['type' => ActivityType::IdeaStatusChanged, 'meta' => ['title' => $title, 'to' => $to->value]]);
    }

    public function memberJoined(): static
    {
        return $this->state(['type' => ActivityType::MemberJoined]);
    }

    public function todoCompleted(string $title = 'Book the car'): static
    {
        return $this->state(['type' => ActivityType::TodoCompleted, 'meta' => ['title' => $title]]);
    }

    public function deadlineAdded(string $title = 'Pay the deposit'): static
    {
        return $this->state(['type' => ActivityType::DeadlineAdded, 'meta' => ['title' => $title]]);
    }
}
