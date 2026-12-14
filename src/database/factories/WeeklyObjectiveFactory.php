<?php

namespace Database\Factories;

use App\Models\Target;
use App\Models\User;
use App\Models\WeeklyObjective;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeeklyObjective> */
class WeeklyObjectiveFactory extends Factory
{
    protected $model = WeeklyObjective::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'target_id' => Target::factory(),
            'week_start' => now()->startOfWeek()->toDateString(),
            'title' => fake()->sentence(6),
            'order' => 1,
            'weight' => 1,
        ];
    }
}
