<?php

namespace App\Services\Domain;

readonly class ReadinessReport
{
    /**
     * @param  array<int, array<string, mixed>>  $breakdown
     * @param  array<string, float|int|string>  $formula
     */
    public function __construct(
        public float $index,
        public float $weightedCoverage,
        public float $mandatoryPenalty,
        public bool $hasMandatoryBelowMinimum,
        public int $requirementsCount,
        public int $mandatoryCount,
        public int $coveredMandatoryCount,
        public float $narrativeCoverage,
        public array $breakdown,
        public array $formula,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'index' => round($this->index, 2),
            'weighted_coverage' => round($this->weightedCoverage, 2),
            'mandatory_penalty' => $this->mandatoryPenalty,
            'has_mandatory_below_minimum' => $this->hasMandatoryBelowMinimum,
            'requirements_count' => $this->requirementsCount,
            'mandatory_count' => $this->mandatoryCount,
            'covered_mandatory_count' => $this->coveredMandatoryCount,
            'narrative_coverage' => round($this->narrativeCoverage, 2),
            'breakdown' => $this->breakdown,
            'formula' => $this->formula,
        ];
    }
}
