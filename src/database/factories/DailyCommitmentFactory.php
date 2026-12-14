<?php

namespace Database\Factories;

use App\Models\DailyCommitment;
use App\Models\Target;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DailyCommitment> */
class DailyCommitmentFactory extends Factory
{
    protected $model = DailyCommitment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'target_id' => Target::factory(),
            'commit_date' => now()->toDateString(),
            'title' => fake()->sentence(5),
            'order' => 1,
            'weight' => 1,
        ];
    }
}
