<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\GroupClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupClass>
 */
class GroupClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Kickboxing Basics', 'Pad Work', 'Sparring Club', 'Conditioning']).' '.fake()->unique()->numberBetween(1, 9999),
            'branch_id' => Branch::factory(),
            'coach_user_id' => User::factory()->coach()->withProfile(),
            'capacity' => null,
            'starts_on' => today()->toDateString(),
            'ends_on' => null,
            'description' => null,
            'is_active' => true,
        ];
    }
}
