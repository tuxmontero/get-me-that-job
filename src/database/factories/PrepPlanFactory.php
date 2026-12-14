<?php

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\PrepPlan;
use App\Models\Target;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrepPlan> */
class PrepPlanFactory extends Factory
{
    protected $model = PrepPlan::class;

    public function definition(): array
    {
        return [
            'target_id' => Target::factory(),
            'user_id' => fn (array $attributes): int => (int) Target::query()->whereKey($attributes['target_id'])->value('user_id'),
            'version' => 1,
            'status' => PlanStatus::Draft,
            'weekly_hours' => 10,
            'start_date' => now()->toDateString(),
            'target_ready_date' => now()->addWeeks(6)->toDateString(),
        ];
    }
}
