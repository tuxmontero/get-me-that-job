<?php

namespace Database\Factories;

use App\Models\CriterionRevision;
use App\Models\SuccessCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CriterionRevision> */
class CriterionRevisionFactory extends Factory
{
    protected $model = CriterionRevision::class;

    public function definition(): array
    {
        return [
            'success_criterion_id' => SuccessCriterion::factory(),
            'before' => ['target_value' => 10],
            'after' => ['target_value' => 5],
            'reason' => 'Adjusted after diagnosis',
            'revised_at' => now(),
        ];
    }
}
