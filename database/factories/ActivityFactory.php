<?php

namespace Database\Factories;

use App\Enums\ActivityType;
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
}
