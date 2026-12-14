<?php

namespace App\Services\Verdicts\Criteria;

use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;

interface CriterionEvaluator
{
    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation;
}
