<?php

namespace App\Services\Domain;

readonly class GapReport
{
    /**
     * @param  array<int, GapEntry>  $entries
     * @param  array<string, int>  $byStrategy
     */
    public function __construct(
        public array $entries,
        public int $requirementsCount,
        public int $mandatoryCount,
        public int $withGapCount,
        public float $totalGapScore,
        public float $totalEstimatedHours,
        public array $byStrategy,
    ) {}

    /** @return array<int, GapEntry> */
    public function topGaps(int $limit = 10): array
    {
        return array_slice(array_values(array_filter($this->entries, fn (GapEntry $entry): bool => $entry->hasGap())), 0, $limit);
    }

    public function mandatoryWithGapCount(): int
    {
        return count(array_filter(
            $this->entries,
            fn (GapEntry $entry): bool => $entry->hasGap() && $entry->requirement->type->value === 'must_have',
        ));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (GapEntry $entry): array => $entry->toArray(), $this->entries),
            'requirements_count' => $this->requirementsCount,
            'mandatory_count' => $this->mandatoryCount,
            'with_gap_count' => $this->withGapCount,
            'mandatory_with_gap_count' => $this->mandatoryWithGapCount(),
            'total_gap_score' => round($this->totalGapScore, 2),
            'total_estimated_hours' => round($this->totalEstimatedHours, 1),
            'by_strategy' => $this->byStrategy,
        ];
    }
}
