<?php

namespace App\Services\Verdicts;

use App\Enums\Verdict;

readonly class PeriodOutcome
{
    /**
     * @param  array<int, ItemOutcome>  $items
     * @param  array<int, CriterionOutcome>  $criteria
     */
    public function __construct(
        public float $score,
        public Verdict $verdict,
        public array $items,
        public array $criteria,
        public bool $hadMovedGoalposts,
        public bool $hasMandatoryFailure,
        public bool $isOverride = false,
        public ?string $overrideReason = null,
        public ?Verdict $originalVerdict = null,
    ) {}

    public function withOverride(Verdict $verdict, string $reason): self
    {
        return new self(
            score: $this->score,
            verdict: $verdict,
            items: $this->items,
            criteria: $this->criteria,
            hadMovedGoalposts: $this->hadMovedGoalposts,
            hasMandatoryFailure: $this->hasMandatoryFailure,
            isOverride: true,
            overrideReason: $reason,
            originalVerdict: $this->isOverride ? ($this->originalVerdict ?? $this->verdict) : $this->verdict,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'score' => round($this->score, 4),
            'verdict' => $this->verdict->value,
            'items' => array_map(fn (ItemOutcome $item): array => $item->toArray(), $this->items),
            'criteria' => array_map(fn (CriterionOutcome $criterion): array => $criterion->toArray(), $this->criteria),
            'had_moved_goalposts' => $this->hadMovedGoalposts,
            'has_mandatory_failure' => $this->hasMandatoryFailure,
            'is_override' => $this->isOverride,
            'override_reason' => $this->overrideReason,
            'original_verdict' => $this->originalVerdict?->value,
        ];
    }
}
