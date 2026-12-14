<?php

namespace App\Services\Verdicts;

use App\Enums\CriterionType;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\Criteria\AiRubricEvaluator;
use App\Services\Verdicts\Criteria\BinaryEvidenceEvaluator;
use App\Services\Verdicts\Criteria\ChecklistEvaluator;
use App\Services\Verdicts\Criteria\CountEvaluator;
use App\Services\Verdicts\Criteria\CriterionEvaluator;
use App\Services\Verdicts\Criteria\DeadlineEvaluator;
use App\Services\Verdicts\Criteria\ExamScoreEvaluator;
use App\Services\Verdicts\Criteria\ExternalConfirmationEvaluator;
use App\Services\Verdicts\Criteria\NumericThresholdEvaluator;
use App\Services\Verdicts\Criteria\SrsEvaluator;

class EvaluatorRegistry
{
    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $evaluator = match ($criterion->typeValue()) {
            CriterionType::BinaryEvidence => app(BinaryEvidenceEvaluator::class),
            CriterionType::NumericThreshold => app(NumericThresholdEvaluator::class),
            CriterionType::Count => app(CountEvaluator::class),
            CriterionType::Deadline => app(DeadlineEvaluator::class),
            CriterionType::ExternalConfirmation => app(ExternalConfirmationEvaluator::class),
            CriterionType::Checklist => app(ChecklistEvaluator::class),
            CriterionType::AiRubric => app(AiRubricEvaluator::class),
            CriterionType::ExamScore => app(ExamScoreEvaluator::class),
            CriterionType::Srs => app(SrsEvaluator::class),
        };

        /** @var CriterionEvaluator $evaluator */
        return $evaluator->evaluate($criterion, $context);
    }
}
