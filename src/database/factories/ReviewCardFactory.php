<?php

namespace Database\Factories;

use App\Models\BankQuestion;
use App\Models\ReviewCard;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewCard> */
class ReviewCardFactory extends Factory
{
    protected $model = ReviewCard::class;

    public function definition(): array
    {
        $question = BankQuestion::factory();

        return [
            'user_id' => User::factory(),
            'reviewable_type' => BankQuestion::class,
            'reviewable_id' => $question,
            'state' => 'new',
            'step' => 0,
            'stability' => null,
            'difficulty' => null,
            'reps' => 0,
            'lapses' => 0,
            'due_at' => now(),
        ];
    }
}
