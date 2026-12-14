<?php

namespace App\Services\Domain;

use App\Enums\GapStrategy;
use App\Models\Requirement;

readonly class GapEntry
{
    public function __construct(
        public Requirement $requirement,
        public int $currentLevel,
        public int $targetLevel,
        public float $gapScore,
        public int $priorityRank,
        public ?GapStrategy $strategy,
        public float $estimatedHours,
        public bool $acceptedRisk,
    ) {}

    public function hasGap(): bool
    {
        return $this->gapScore > 0;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'requirement_id' => (int) $this->requirement->getKey(),
            'description' => $this->requirement->description,
            'type' => $this->requirement->type->value,
            'current_level' => $this->currentLevel,
            'target_level' => $this->targetLevel,
            'gap_score' => $this->gapScore,
            'priority_rank' => $this->priorityRank,
            'strategy' => $this->strategy?->value,
            'estimated_hours' => $this->estimatedHours,
            'accepted_risk' => $this->acceptedRisk,
        ];
    }
}
