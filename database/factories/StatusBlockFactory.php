<?php

namespace Database\Factories;

use App\Models\StatusBlock;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusBlock>
 */
class StatusBlockFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'title' => fake()->words(2, true),
        ];
    }
}
