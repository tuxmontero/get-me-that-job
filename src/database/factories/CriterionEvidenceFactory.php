<?php

namespace Database\Factories;

use App\Enums\CriterionEvidenceType;
use App\Models\CriterionEvidence;
use App\Models\SuccessCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CriterionEvidence> */
class CriterionEvidenceFactory extends Factory
{
    protected $model = CriterionEvidence::class;

    public function definition(): array
    {
        return [
            'success_criterion_id' => SuccessCriterion::factory(),
            'type' => CriterionEvidenceType::Note,
            'value' => fake()->url(),
            'attached_at' => now(),
        ];
    }
}
