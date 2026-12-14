<?php

namespace Database\Factories;

use App\Enums\PrepTaskStatus;
use App\Enums\PrepTaskType;
use App\Models\PrepPhase;
use App\Models\PrepTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrepTask> */
class PrepTaskFactory extends Factory
{
    protected $model = PrepTask::class;

    public function definition(): array
    {
        return [
            'prep_phase_id' => PrepPhase::factory(),
            'type' => PrepTaskType::Learn,
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'estimated_hours' => 4,
            'status' => PrepTaskStatus::Proposed,
            'source' => 'template',
        ];
    }
}
