<?php

namespace Database\Factories;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Deck> */
class DeckFactory extends Factory
{
    protected $model = Deck::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'source' => 'user',
            'redistributable' => false,
            'settings' => ['desired_retention' => 0.9, 'new_per_day' => 20, 'reviews_per_day' => 200],
        ];
    }
}
