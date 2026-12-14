<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\ThresholdComparator;
use Throwable;

class CountEvaluator implements CriterionEvaluator
{
    public function __construct(
        protected CountQueryRunner $runner,
        protected ThresholdComparator $comparator,
    ) {}

    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $countQuery = $criterion->countQueryData();

        if ($countQuery === null || $countQuery === []) {
            return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.count_query_missing'));
        }

        try {
            $measured = $this->runner->run($countQuery, $context);
        } catch (Throwable $exception) {
            return new CriterionEvaluation(
                result: CriterionResult::Fail,
                note: __('verdicts.count_query_invalid', ['message' => $exception->getMessage()]),
            );
        }

        $result = $this->comparator->compare(
            measured: (float) $measured,
            target: $criterion->target_value,
            partial: $criterion->partial_value,
            comparison: $criterion->comparisonValue(),
        );

        return new CriterionEvaluation(
            result: $result,
            measuredValue: (float) $measured,
            note: __('verdicts.count_note', [
                'measured' => $measured,
                'target' => $criterion->target_value,
                'partial' => $criterion->partial_value ?? '—',
            ]),
        );
    }
}
