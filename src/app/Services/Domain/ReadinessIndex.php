<?php

namespace App\Services\Domain;

use App\Enums\RequirementStatus;
use App\Enums\RequirementType;
use App\Models\Requirement;
use App\Models\Target;
use App\Models\TopicMastery;
use App\Models\UserSkill;
use App\Services\Exams\SrsMemoryCalculator;
use Illuminate\Support\Collection;

class ReadinessIndex
{
    public function __construct(protected SrsMemoryCalculator $srsMemory) {}

    public function calculate(Target $target): ReadinessReport
    {
        $requirements = $target->requirements()
            ->where('status', RequirementStatus::Accepted->value)
            ->with(['skill', 'examTopics', 'stories', 'portfolioProjects'])
            ->get();

        $userSkills = UserSkill::query()
            ->where('user_id', $target->user_id)
            ->get()
            ->keyBy('skill_id');

        $mastery = TopicMastery::query()
            ->where('user_id', $target->user_id)
            ->get()
            ->keyBy('exam_topic_id');

        $experienceWeight = (float) config('gmtj.readiness.experience_weight', 0.5);
        $knowledgeWeight = (float) config('gmtj.readiness.knowledge_weight', 0.5);
        $weightTotal = max(0.0001, $experienceWeight + $knowledgeWeight);
        $experienceWeight /= $weightTotal;
        $knowledgeWeight /= $weightTotal;

        $minimumLevel = (int) config('gmtj.readiness.mandatory_min_level', 2);
        $penaltyFactor = (float) config('gmtj.readiness.mandatory_penalty', 0.6);

        $weightedCoverage = 0.0;
        $weightSum = 0.0;
        $mandatory = 0;
        $coveredMandatory = 0;
        $narrativeMandatory = 0;
        $breakdown = [];
        $hasMandatoryBelowMinimum = false;

        foreach ($requirements as $requirement) {
            $current = $this->currentLevel($requirement, $userSkills);
            $targetLevel = max(0, min(4, (int) $requirement->target_level));
            $experienceCoverage = $targetLevel === 0 ? 1.0 : min((float) $current, (float) $targetLevel) / $targetLevel;

            $topicIds = $requirement->examTopics->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
            $knowledgeCoverage = $experienceCoverage;

            if ($topicIds !== []) {
                $scores = collect($topicIds)
                    ->map(fn (int $id): ?float => $mastery->has($id) ? (float) $mastery->get($id)->score / 100 : null)
                    ->filter(fn (?float $score): bool => $score !== null);

                $examCoverage = $scores->isEmpty() ? 0.0 : (float) $scores->avg();
                $cardMemory = $this->srsMemory->forTopics($target->user, $topicIds);

                $knowledgeCoverage = $cardMemory === null
                    ? $examCoverage
                    : ((float) config('gmtj.readiness.exam_weight', 0.6) * $examCoverage)
                        + ((float) config('gmtj.readiness.cards_weight', 0.4) * $cardMemory);
            }

            $combined = ($experienceWeight * $experienceCoverage) + ($knowledgeWeight * $knowledgeCoverage);
            $weight = max(0.0, (float) $requirement->weight);
            $weightedCoverage += $combined * $weight;
            $weightSum += $weight;

            $isMandatory = $requirement->type === RequirementType::MustHave;

            if ($isMandatory) {
                $mandatory++;

                if ($current >= $targetLevel) {
                    $coveredMandatory++;
                }

                if ($current < $minimumLevel) {
                    $hasMandatoryBelowMinimum = true;
                }

                if ($requirement->stories->isNotEmpty() || $requirement->portfolioProjects->isNotEmpty()) {
                    $narrativeMandatory++;
                }
            }

            $breakdown[] = [
                'requirement_id' => (int) $requirement->getKey(),
                'description' => $requirement->description,
                'type' => $requirement->type->value,
                'current_level' => $current,
                'target_level' => $targetLevel,
                'experience_coverage' => round($experienceCoverage * 100, 2),
                'knowledge_coverage' => round($knowledgeCoverage * 100, 2),
                'combined_coverage' => round($combined * 100, 2),
                'weight' => $weight,
                'has_exam_topics' => $topicIds !== [],
            ];
        }

        $coverage = $weightSum > 0 ? $weightedCoverage / $weightSum : 0.0;
        $penalty = $hasMandatoryBelowMinimum ? $penaltyFactor : 1.0;
        $index = max(0.0, min(100.0, $coverage * 100 * $penalty));
        $narrativeCoverage = $mandatory > 0 ? ($narrativeMandatory / $mandatory) * 100 : 0.0;

        return new ReadinessReport(
            index: $index,
            weightedCoverage: $coverage * 100,
            mandatoryPenalty: $penalty,
            hasMandatoryBelowMinimum: $hasMandatoryBelowMinimum,
            requirementsCount: $requirements->count(),
            mandatoryCount: $mandatory,
            coveredMandatoryCount: $coveredMandatory,
            narrativeCoverage: $narrativeCoverage,
            breakdown: $breakdown,
            formula: [
                'experience_weight' => $experienceWeight,
                'knowledge_weight' => $knowledgeWeight,
                'mandatory_min_level' => $minimumLevel,
                'mandatory_penalty' => $penaltyFactor,
                'expression' => 'index = 100 × Σ(weight × (w_exp × exp_coverage + w_know × knowledge_coverage)) / Σ(weight) × mandatory_penalty',
            ],
        );
    }

    /** @param Collection<int, UserSkill> $userSkills */
    protected function currentLevel(Requirement $requirement, Collection $userSkills): int
    {
        if ($requirement->current_level !== null) {
            return max(0, min(4, (int) $requirement->current_level));
        }

        if ($requirement->skill_id !== null) {
            $userSkill = $userSkills->get($requirement->skill_id);

            return $userSkill !== null ? max(0, min(4, (int) $userSkill->level)) : 0;
        }

        return 0;
    }
}
