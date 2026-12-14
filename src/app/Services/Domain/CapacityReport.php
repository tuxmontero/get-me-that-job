<?php

namespace App\Services\Domain;

use Carbon\CarbonImmutable;

readonly class CapacityReport
{
    /**
     * @param  array<int, array<string, mixed>>  $options
     * @param  array<int, float>  $taskHours
     */
    public function __construct(
        public float $weeklyHours,
        public float $requiredHours,
        public float $availableHours,
        public float $availableWeeks,
        public bool $fits,
        public float $surplusHours,
        public float $deficitHours,
        public ?float $weeksNeeded,
        public ?CarbonImmutable $projectedFinish,
        public array $options,
        public array $taskHours,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'weekly_hours' => $this->weeklyHours,
            'required_hours' => round($this->requiredHours, 2),
            'available_hours' => round($this->availableHours, 2),
            'available_weeks' => round($this->availableWeeks, 2),
            'fits' => $this->fits,
            'surplus_hours' => round($this->surplusHours, 2),
            'deficit_hours' => round($this->deficitHours, 2),
            'weeks_needed' => $this->weeksNeeded === null ? null : round($this->weeksNeeded, 2),
            'projected_finish' => $this->projectedFinish?->toDateString(),
            'options' => $this->options,
            'task_hours' => array_map(fn (float $hours): float => round($hours, 2), $this->taskHours),
        ];
    }
}
