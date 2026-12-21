<?php

namespace Database\Factories;

use App\Enums\MemberColor;
use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'user_id' => User::factory(),
            'role' => MemberRole::Member,
            'color' => fake()->randomElement(MemberColor::cases()),
        ];
    }

    public function organizer(): static
    {
        return $this->state(['role' => MemberRole::Organizer]);
    }
}
