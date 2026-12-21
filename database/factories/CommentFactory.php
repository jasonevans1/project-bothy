<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Idea;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'idea_id' => Idea::factory(),
            'member_id' => fn (array $attributes) => Member::factory()->state(['trip_id' => Idea::whereKey($attributes['idea_id'])->value('trip_id')]),
            'body' => fake()->sentence(),
        ];
    }
}
