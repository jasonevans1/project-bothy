<?php

namespace Database\Factories;

use App\Enums\IdeaCategory;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Idea>
 */
class IdeaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'created_by' => fn (array $attributes) => Member::factory()->state(['trip_id' => $attributes['trip_id']]),
            'category' => IdeaCategory::Sight,
            'title' => fake()->sentence(3),
            'status' => IdeaStatus::Proposed,
        ];
    }
}
