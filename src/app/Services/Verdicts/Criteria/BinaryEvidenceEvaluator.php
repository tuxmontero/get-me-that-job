<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;

class BinaryEvidenceEvaluator implements CriterionEvaluator
{
    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $result = $criterion->resultValue();

        if ($result === CriterionResult::Pending) {
            return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.not_evaluated'));
        }

        if (! $criterion->hasEvidence()) {
            return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.evidence_required'));
        }

        return new CriterionEvaluation(
            result: $result,
            measuredValue: $result === CriterionResult::Pass ? 1.0 : 0.5,
        );
    }
}
