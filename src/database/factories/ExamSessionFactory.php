<?php

namespace Database\Factories;

use App\Enums\ExamMode;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamSession> */
class ExamSessionFactory extends Factory
{
    protected $model = ExamSession::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mode' => ExamMode::Fixed,
            'difficulty_min' => 1,
            'difficulty_max' => 4,
            'language' => 'en',
            'question_count' => 1,
            'started_at' => now()->subMinutes(20),
            'finished_at' => now()->subMinute(),
        ];
    }
}
