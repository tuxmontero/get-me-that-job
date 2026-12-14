<?php

namespace Database\Factories;

use App\Models\BankQuestion;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamAnswer> */
class ExamAnswerFactory extends Factory
{
    protected $model = ExamAnswer::class;

    public function definition(): array
    {
        return [
            'exam_session_id' => ExamSession::factory(),
            'bank_question_id' => BankQuestion::factory(),
            'answer' => fake()->paragraph(),
            'is_correct' => fake()->boolean(),
            'difficulty_at_time' => 2,
        ];
    }
}
