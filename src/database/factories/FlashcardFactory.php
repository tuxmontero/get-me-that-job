<?php

namespace Database\Factories;

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\Flashcard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Flashcard> */
class FlashcardFactory extends Factory
{
    protected $model = Flashcard::class;

    public function definition(): array
    {
        return [
            'deck_id' => Deck::factory(),
            'type' => FlashcardType::Basic,
            'front' => fake()->sentence(),
            'back' => fake()->paragraph(),
            'language' => 'en',
            'origin' => 'user',
            'status' => 'active',
            'tags' => [],
        ];
    }
}
