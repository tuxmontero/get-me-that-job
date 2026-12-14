<?php

namespace Database\Factories;

use App\Enums\CriterionComparison;
use App\Enums\CriterionResult;
use App\Enums\CriterionType;
use App\Models\SuccessCriterion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SuccessCriterion> */
class SuccessCriterionFactory extends Factory
{
    protected $model = SuccessCriterion::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'target_id' => null,
            'evaluable_type' => 'target',
            'evaluable_id' => 0,
            'type' => CriterionType::Deadline,
            'description' => fake()->sentence(),
            'is_mandatory' => false,
            'weight' => 1,
            'comparison' => CriterionComparison::Gte,
            'result' => CriterionResult::Pass,
        ];
    }
}
