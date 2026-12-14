<?php

namespace Database\Factories;

use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Story> */
class StoryFactory extends Factory
{
    protected $model = Story::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'situation' => fake()->paragraph(),
            'task' => fake()->paragraph(),
            'action' => fake()->paragraph(),
            'result' => fake()->paragraph(),
            'strength' => 3,
        ];
    }
}
