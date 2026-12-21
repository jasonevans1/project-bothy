<?php

namespace Database\Factories;

use App\Enums\EventType;
use App\Models\Event;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'created_by' => fn (array $attributes) => Member::factory()->state(['trip_id' => $attributes['trip_id']]),
            'type' => EventType::Deadline,
            'title' => fake()->sentence(3),
            'date' => '2027-06-01',
        ];
    }

    public function personal(Member $owner): static
    {
        return $this->state([
            'trip_id' => $owner->trip_id,
            'created_by' => $owner->id,
            'owner_member_id' => $owner->id,
            'type' => EventType::Personal,
        ]);
    }
}
