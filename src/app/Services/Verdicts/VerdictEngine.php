<?php

namespace App\Services\Verdicts;

use App\Contracts\HasSuccessCriteria;
use App\Enums\CriterionResult;
use App\Enums\Verdict;
use App\Models\SuccessCriterion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class VerdictEngine
{
    public function __construct(protected EvaluatorRegistry $evaluators) {}

    public function evaluateItem(HasSuccessCriteria $item, EvaluationContext $context): ItemOutcome
    {
        $criteria = $item->successCriteria()
            ->where('user_id', $context->user->id)
            ->with(['evidence', 'revisions'])
            ->get();

        return $this->itemFromCriteria($item, $criteria, $context);
    }

    /** @param iterable<int, HasSuccessCriteria> $items */
    public function evaluateItems(iterable $items, EvaluationContext $context): PeriodOutcome
    {
        /** @var array<int, HasSuccessCriteria> $items */
        $items = is_array($items) ? array_values($items) : iterator_to_array($items, false);

        $itemOutcomes = [];

        foreach ($items as $item) {
            $itemOutcomes[] = $this->evaluateItem($item, $context);
        }

        $weightedTotal = 0.0;
        $weightSum = 0.0;
        $hasMandatoryFailure = false;
        $hadMovedGoalposts = false;

        foreach ($items as $index => $item) {
            $weight = max(0.0, $item->verdictWeight());
            $outcome = $itemOutcomes[$index];
            $weightedTotal += $outcome->score * $weight;
            $weightSum += $weight;
            $hasMandatoryFailure = $hasMandatoryFailure || $outcome->hasMandatoryFailure;
            $hadMovedGoalposts = $hadMovedGoalposts || $outcome->hadMovedGoalposts;
        }

        $score = $weightSum > 0 ? $weightedTotal / $weightSum : 0.0;
        $verdict = $this->capForMandatoryFailure($this->verdictForScore($score), $hasMandatoryFailure);

        return new PeriodOutcome(
            score: $score,
            verdict: $verdict,
            items: $itemOutcomes,
            criteria: [],
            hadMovedGoalposts: $hadMovedGoalposts,
            hasMandatoryFailure: $hasMandatoryFailure,
        );
    }

    /** @param Collection<int, SuccessCriterion> $criteria */
    public function evaluateCriteria(Collection $criteria, EvaluationContext $context): PeriodOutcome
    {
        $outcomes = $criteria
            ->map(fn (SuccessCriterion $criterion): CriterionOutcome => $this->criterionOutcome($criterion, $context))
            ->values()
            ->all();

        return $this->periodFromCriteria($outcomes);
    }

    public function criterionOutcome(SuccessCriterion $criterion, EvaluationContext $context): CriterionOutcome
    {
        $evaluation = $this->evaluators->evaluate($criterion, $context);
        $result = $evaluation->result === CriterionResult::Pending
            ? CriterionResult::Fail
            : $evaluation->result;

        $score = match ($result) {
            CriterionResult::Pass => 1.0,
            CriterionResult::Partial => 0.5,
            CriterionResult::Fail => 0.0,
        };

        $hadRevision = $criterion->relationLoaded('revisions')
            ? $criterion->revisions->isNotEmpty()
            : $criterion->revisions()->exists();

        return new CriterionOutcome(
            criterionId: (int) $criterion->getKey(),
            type: $criterion->typeValue(),
            result: $result,
            score: $score,
            isMandatory: (bool) $criterion->is_mandatory,
            weight: (float) $criterion->weight,
            measuredValue: $evaluation->measuredValue,
            note: $evaluation->note,
            hadRevision: $hadRevision,
        );
    }

    public function verdictForScore(float $score): Verdict
    {
        $score = round($score, 4);
        $pass = (float) config('gmtj.verdicts.pass_threshold', 0.8);
        $partial = (float) config('gmtj.verdicts.partial_threshold', 0.5);

        if ($score >= $pass) {
            return Verdict::Pass;
        }

        if ($score >= $partial) {
            return Verdict::Partial;
        }

        return Verdict::Fail;
    }

    public function applyOverride(PeriodOutcome $outcome, Verdict $verdict, string $reason): PeriodOutcome
    {
        return $outcome->withOverride($verdict, $reason);
    }

    /** @param Collection<int, SuccessCriterion> $criteria */
    protected function itemFromCriteria(
        HasSuccessCriteria $item,
        Collection $criteria,
        EvaluationContext $context,
    ): ItemOutcome {
        $outcomes = $criteria
            ->map(fn (SuccessCriterion $criterion): CriterionOutcome => $this->criterionOutcome($criterion, $context))
            ->values()
            ->all();

        $period = $this->periodFromCriteria($outcomes);

        $type = $item instanceof Model ? $item->getMorphClass() : class_basename($item);
        $id = $item instanceof Model ? $item->getKey() : spl_object_id($item);

        return new ItemOutcome(
            type: (string) $type,
            id: $id ?? 0,
            title: $item->verdictTitle(),
            score: $period->score,
            verdict: $period->verdict,
            criteria: $outcomes,
            hasMandatoryFailure: $period->hasMandatoryFailure,
            hadMovedGoalposts: $period->hadMovedGoalposts,
        );
    }

    /** @param array<int, CriterionOutcome> $outcomes */
    protected function periodFromCriteria(array $outcomes): PeriodOutcome
    {
        $weightedTotal = 0.0;
        $weightSum = 0.0;
        $hasMandatoryFailure = false;
        $hadMovedGoalposts = false;

        foreach ($outcomes as $outcome) {
            $weight = max(0.0, $outcome->weight);
            $weightedTotal += $outcome->score * $weight;
            $weightSum += $weight;
            $hasMandatoryFailure = $hasMandatoryFailure
                || ($outcome->isMandatory && $outcome->result === CriterionResult::Fail);
            $hadMovedGoalposts = $hadMovedGoalposts || $outcome->hadRevision;
        }

        $score = $weightSum > 0 ? $weightedTotal / $weightSum : 0.0;
        $verdict = $this->capForMandatoryFailure($this->verdictForScore($score), $hasMandatoryFailure);

        return new PeriodOutcome(
            score: $score,
            verdict: $verdict,
            items: [],
            criteria: $outcomes,
            hadMovedGoalposts: $hadMovedGoalposts,
            hasMandatoryFailure: $hasMandatoryFailure,
        );
    }

    protected function capForMandatoryFailure(Verdict $verdict, bool $hasMandatoryFailure): Verdict
    {
        if ($hasMandatoryFailure && $verdict === Verdict::Pass) {
            return Verdict::Partial;
        }

        return $verdict;
    }
}
