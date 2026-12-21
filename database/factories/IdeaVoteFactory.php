<?php

namespace Database\Factories;

use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdeaVote>
 */
class IdeaVoteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'idea_id' => Idea::factory(),
            'member_id' => fn (array $attributes) => Member::factory()->state(['trip_id' => Idea::whereKey($attributes['idea_id'])->value('trip_id')]),
            'score' => fake()->numberBetween(0, 3),
        ];
    }
}
