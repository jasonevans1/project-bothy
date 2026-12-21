<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Todo;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Todo>
 */
class TodoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'created_by' => fn (array $attributes) => Member::factory()->state(['trip_id' => $attributes['trip_id']]),
            'title' => fake()->sentence(3),
        ];
    }
}
