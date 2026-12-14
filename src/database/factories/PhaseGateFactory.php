<?php

namespace Database\Factories;

use App\Enums\PhaseGateStatus;
use App\Models\PhaseGate;
use App\Models\PrepPhase;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PhaseGate> */
class PhaseGateFactory extends Factory
{
    protected $model = PhaseGate::class;

    public function definition(): array
    {
        return [
            'prep_phase_id' => PrepPhase::factory(),
            'status' => PhaseGateStatus::Open,
        ];
    }
}
