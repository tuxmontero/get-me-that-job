<?php

namespace App\Services\Verdicts;

use App\Enums\Verdict;

readonly class ItemOutcome
{
    /** @param array<int, CriterionOutcome> $criteria */
    public function __construct(
        public string $type,
        public int|string $id,
        public string $title,
        public float $score,
        public Verdict $verdict,
        public array $criteria,
        public bool $hasMandatoryFailure,
        public bool $hadMovedGoalposts,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
            'title' => $this->title,
            'score' => round($this->score, 4),
            'verdict' => $this->verdict->value,
            'mandatory_failure' => $this->hasMandatoryFailure,
            'had_moved_goalposts' => $this->hadMovedGoalposts,
            'criteria' => array_map(fn (CriterionOutcome $criterion): array => $criterion->toArray(), $this->criteria),
        ];
    }
}
