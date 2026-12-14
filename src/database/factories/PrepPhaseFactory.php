<?php

namespace Database\Factories;

use App\Models\PrepPhase;
use App\Models\PrepPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrepPhase> */
class PrepPhaseFactory extends Factory
{
    protected $model = PrepPhase::class;

    public function definition(): array
    {
        return [
            'prep_plan_id' => PrepPlan::factory(),
            'name' => 'Diagnóstico',
            'order' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'focus' => fake()->sentence(),
        ];
    }
}
