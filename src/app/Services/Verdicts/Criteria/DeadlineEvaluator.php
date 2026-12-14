<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;

class DeadlineEvaluator implements CriterionEvaluator
{
    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $result = $criterion->resultValue();

        if ($result === CriterionResult::Pending) {
            return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.not_evaluated'));
        }

        if ($result === CriterionResult::Pass
            && $criterion->deadline_at !== null
            && $criterion->deadline_at->lt($context->now)) {
            return new CriterionEvaluation(
                result: CriterionResult::Partial,
                measuredValue: 1.0,
                note: __('verdicts.after_deadline', ['date' => $criterion->deadline_at->toDateString()]),
            );
        }

        return new CriterionEvaluation(
            result: $result,
            measuredValue: $result === CriterionResult::Pass ? 1.0 : 0.5,
        );
    }
}
