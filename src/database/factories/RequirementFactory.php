<?php

namespace Database\Factories;

use App\Enums\RequirementOrigin;
use App\Enums\RequirementStatus;
use App\Enums\RequirementType;
use App\Models\Requirement;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Requirement> */
class RequirementFactory extends Factory
{
    protected $model = Requirement::class;

    public function definition(): array
    {
        return [
            'target_id' => Target::factory(),
            'description' => fake()->sentence(8),
            'type' => RequirementType::MustHave,
            'origin' => RequirementOrigin::JobDescription,
            'target_level' => 2,
            'weight' => 1,
            'status' => RequirementStatus::Accepted,
            'current_level' => 0,
        ];
    }
}
