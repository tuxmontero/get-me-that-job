<?php

namespace App\Services\Verdicts;

use App\Enums\CriterionComparison;
use App\Enums\CriterionResult;

class ThresholdComparator
{
    public function compare(
        float $measured,
        ?float $target,
        ?float $partial,
        CriterionComparison $comparison = CriterionComparison::Gte,
    ): CriterionResult {
        if ($target === null) {
            return CriterionResult::Fail;
        }

        return match ($comparison) {
            CriterionComparison::Gte => $this->atLeast($measured, $target, $partial),
            CriterionComparison::Lte => $this->atMost($measured, $target, $partial),
            CriterionComparison::Eq => abs($measured - $target) < 0.0001
                ? CriterionResult::Pass
                : CriterionResult::Fail,
        };
    }

    protected function atLeast(float $measured, float $target, ?float $partial): CriterionResult
    {
        if ($measured >= $target) {
            return CriterionResult::Pass;
        }

        if ($partial !== null && $measured >= $partial) {
            return CriterionResult::Partial;
        }

        return CriterionResult::Fail;
    }

    protected function atMost(float $measured, float $target, ?float $partial): CriterionResult
    {
        if ($measured <= $target) {
            return CriterionResult::Pass;
        }

        if ($partial !== null && $measured <= $partial) {
            return CriterionResult::Partial;
        }

        return CriterionResult::Fail;
    }
}
