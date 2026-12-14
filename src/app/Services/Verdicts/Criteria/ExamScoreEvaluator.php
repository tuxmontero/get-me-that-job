<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\SuccessCriterion;
use App\Models\TopicMastery;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\ThresholdComparator;

class ExamScoreEvaluator implements CriterionEvaluator
{
    public function __construct(protected ThresholdComparator $comparator) {}

    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $measured = $criterion->measured_value;
        $notes = [];

        if ($measured === null) {
            $query = $criterion->countQueryData() ?? [];
            $topicIds = $query['topic_ids'] ?? null;

            if (! is_array($topicIds) || $topicIds === []) {
                return new CriterionEvaluation(CriterionResult::Fail, null, __('verdicts.exam_topics_missing'));
            }

            $queryBuilder = TopicMastery::query()
                ->where('user_id', $context->user->id)
                ->whereIn('exam_topic_id', array_map('intval', $topicIds));

            $minEvidence = (int) ($query['min_evidence'] ?? 1);
            $queryBuilder->where('evidence_count', '>=', $minEvidence);

            $scores = $queryBuilder->pluck('score')->map(fn (mixed $value): float => (float) $value);

            if ($scores->isEmpty()) {
                return new CriterionEvaluation(CriterionResult::Fail, 0.0, __('verdicts.exam_no_evidence'));
            }

            $aggregate = (string) ($query['aggregate'] ?? 'avg');
            $measured = $aggregate === 'min' ? (float) $scores->min() : (float) $scores->avg();
            $notes[] = __('verdicts.exam_aggregate_note', ['aggregate' => $aggregate, 'count' => $scores->count()]);
        }

        $result = $this->comparator->compare(
            measured: $measured,
            target: $criterion->target_value,
            partial: $criterion->partial_value,
            comparison: $criterion->comparisonValue(),
        );

        return new CriterionEvaluation(
            result: $result,
            measuredValue: $measured,
            note: implode(' ', $notes),
        );
    }
}
