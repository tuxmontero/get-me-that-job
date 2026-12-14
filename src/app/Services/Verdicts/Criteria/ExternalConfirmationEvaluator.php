<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;

class ExternalConfirmationEvaluator implements CriterionEvaluator
{
    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        if ($criterion->hasConfirmation()) {
            return new CriterionEvaluation(CriterionResult::Pass, 1.0, __('verdicts.confirmed'));
        }

        if ($criterion->resultValue() === CriterionResult::Partial) {
            return new CriterionEvaluation(CriterionResult::Partial, 0.5);
        }

        return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.confirmation_required'));
    }
}
