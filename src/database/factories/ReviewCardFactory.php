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
        return [
            'user_id' => User::factory(),
            'bank_question_id' => BankQuestion::factory(),
            'ease_factor' => 2.5,
            'interval_days' => 0,
            'repetitions' => 0,
            'stability' => 0,
            'difficulty' => 5,
            'due_at' => now(),
            'lapses' => 0,
        ];
    }
}
