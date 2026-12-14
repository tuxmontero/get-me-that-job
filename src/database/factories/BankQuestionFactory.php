<?php

namespace Database\Factories;

use App\Enums\AnswerOrigin;
use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\BankQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<BankQuestion> */
class BankQuestionFactory extends Factory
{
    protected $model = BankQuestion::class;

    public function definition(): array
    {
        $prompt = fake()->unique()->sentence(12);

        return [
            'difficulty' => Difficulty::Intermediate,
            'type' => QuestionType::Open,
            'language' => 'en',
            'prompt' => $prompt,
            'reference_answer' => fake()->paragraph(),
            'key_points' => ['point one', 'point two'],
            'answer_origin' => AnswerOrigin::User,
            'status' => QuestionStatus::Active,
            'content_hash' => hash('sha256', Str::lower($prompt)),
        ];
    }
}
