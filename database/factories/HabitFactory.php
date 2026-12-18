<?php

namespace Database\Factories;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Habit>
 */
class HabitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true), 'color' => 4294565285, 'created' => today()->subDays(7)->toDateString(),
            'days' => [1, 2, 3, 4, 5, 6, 7], 'reminder' => 480,
        ];
    }
}
