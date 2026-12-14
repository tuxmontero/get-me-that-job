<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\ThresholdComparator;

class NumericThresholdEvaluator implements CriterionEvaluator
{
    public function __construct(protected ThresholdComparator $comparator) {}

    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        if ($criterion->measured_value === null) {
            return new CriterionEvaluation(
                result: $criterion->resultValue() === CriterionResult::Pending ? CriterionResult::Fail : $criterion->resultValue(),
                note: $criterion->resultValue() === CriterionResult::Pending ? __('verdicts.not_evaluated') : '',
            );
        }

        $result = $this->comparator->compare(
            measured: $criterion->measured_value,
            target: $criterion->target_value,
            partial: $criterion->partial_value,
            comparison: $criterion->comparisonValue(),
        );

        return new CriterionEvaluation(
            result: $result,
            measuredValue: $criterion->measured_value,
            note: __('verdicts.numeric_note', [
                'measured' => $criterion->measured_value,
                'target' => $criterion->target_value,
                'partial' => $criterion->partial_value ?? '—',
                'unit' => $criterion->unit ?? '',
            ]),
        );
    }
}
