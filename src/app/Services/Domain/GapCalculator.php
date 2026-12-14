<?php

namespace App\Services\Domain;

use App\Enums\GapStrategy;
use App\Enums\RequirementStatus;
use App\Enums\RequirementType;
use App\Enums\SkillCategory;
use App\Models\Gap;
use App\Models\Requirement;
use App\Models\Skill;
use App\Models\Target;
use App\Models\UserSkill;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GapCalculator
{
    public function calculate(Target $target): GapReport
    {
        $user = $target->user;
        $requirements = $target->requirements()
            ->where('status', RequirementStatus::Accepted->value)
            ->with(['skill', 'gap'])
            ->get();

        $userSkills = UserSkill::query()
            ->where('user_id', $target->user_id)
            ->get()
            ->keyBy('skill_id');

        $entries = $requirements
            ->map(fn (Requirement $requirement): GapEntry => $this->entryFor($requirement, $userSkills))
            ->all();

        usort($entries, function (GapEntry $a, GapEntry $b): int {
            $aMandatory = $a->requirement->type === RequirementType::MustHave ? 1 : 0;
            $bMandatory = $b->requirement->type === RequirementType::MustHave ? 1 : 0;

            return [$bMandatory, $b->gapScore, $b->targetLevel] <=> [$aMandatory, $a->gapScore, $a->targetLevel];
        });

        $ranked = [];
        $totalGap = 0.0;
        $totalHours = 0.0;
        $withGap = 0;
        $mandatory = 0;
        $byStrategy = [];

        foreach ($entries as $index => $entry) {
            if ($entry->requirement->type === RequirementType::MustHave) {
                $mandatory++;
            }

            $totalGap += $entry->gapScore;
            $totalHours += $entry->estimatedHours;

            if ($entry->hasGap()) {
                $withGap++;
                $strategy = $entry->strategy instanceof GapStrategy ? $entry->strategy->value : 'learn';
                $byStrategy[$strategy] = ($byStrategy[$strategy] ?? 0) + 1;
            }

            $ranked[] = new GapEntry(
                requirement: $entry->requirement,
                currentLevel: $entry->currentLevel,
                targetLevel: $entry->targetLevel,
                gapScore: $entry->gapScore,
                priorityRank: $index + 1,
                strategy: $entry->strategy,
                estimatedHours: $entry->estimatedHours,
                acceptedRisk: $entry->acceptedRisk,
            );
        }

        return new GapReport(
            entries: $ranked,
            requirementsCount: $requirements->count(),
            mandatoryCount: $mandatory,
            withGapCount: $withGap,
            totalGapScore: $totalGap,
            totalEstimatedHours: $totalHours,
            byStrategy: $byStrategy,
        );
    }

    public function sync(Target $target): GapReport
    {
        $report = $this->calculate($target);

        DB::transaction(function () use ($target, $report): void {
            $kept = [];

            foreach ($report->entries as $entry) {
                $requirement = $entry->requirement;

                if (! $entry->hasGap()) {
                    Gap::query()->where('requirement_id', $requirement->getKey())->delete();

                    continue;
                }

                $gap = Gap::query()->updateOrCreate(
                    ['requirement_id' => $requirement->getKey()],
                    [
                        'user_id' => $target->user_id,
                        'target_id' => $target->id,
                        'current_level' => $entry->currentLevel,
                        'target_level' => $entry->targetLevel,
                        'gap_score' => $entry->gapScore,
                        'priority_rank' => $entry->priorityRank,
                        'strategy' => $entry->strategy ?? GapStrategy::Learn,
                        'estimated_hours' => $entry->estimatedHours,
                        'accepted_risk' => $entry->acceptedRisk,
                    ],
                );

                $kept[] = $gap->id;
            }

            Gap::query()
                ->whereHas('requirement', fn ($query) => $query->where('target_id', $target->id))
                ->when($kept !== [], fn ($query) => $query->whereNotIn('id', $kept))
                ->delete();
        });

        return $report;
    }

    /** @param Collection<int, UserSkill> $userSkills */
    protected function entryFor(Requirement $requirement, Collection $userSkills): GapEntry
    {
        $current = $requirement->current_level;

        if ($current === null && $requirement->skill_id !== null) {
            $userSkill = $userSkills->get($requirement->skill_id);
            $current = $userSkill !== null ? (int) $userSkill->level : 0;
        }

        $current = max(0, min(4, (int) $current));
        $targetLevel = max(0, min(4, (int) $requirement->target_level));
        $weight = max(0.0, (float) $requirement->weight);
        $gapLevels = max(0, $targetLevel - $current);
        $gapScore = $gapLevels * $weight;

        if ($gapLevels === 0) {
            $strategy = null;
            $hours = 0.0;
        } else {
            $strategy = $this->strategyFor($requirement, $current, $targetLevel);
            $hours = $gapLevels * (float) config("gmtj.gaps.hours_per_level.{$strategy->value}", 6);
        }

        return new GapEntry(
            requirement: $requirement,
            currentLevel: $current,
            targetLevel: $targetLevel,
            gapScore: $gapScore,
            priorityRank: 0,
            strategy: $strategy,
            estimatedHours: $hours,
            acceptedRisk: (bool) $requirement->gap?->accepted_risk,
        );
    }

    protected function strategyFor(Requirement $requirement, int $current, int $targetLevel): GapStrategy
    {
        $skill = $requirement->skill;

        if ($skill?->category === SkillCategory::Certification) {
            return GapStrategy::Certify;
        }

        if ($skill !== null && $this->hasAdjacentExperience($requirement, $skill)) {
            return GapStrategy::ReframeExistingExperience;
        }

        $default = (string) config("gmtj.gaps.default_strategy.{$targetLevel}", 'learn');

        return GapStrategy::tryFrom($default) ?? GapStrategy::Learn;
    }

    protected function hasAdjacentExperience(Requirement $requirement, Skill $skill): bool
    {
        if ($skill->parent_id === null) {
            return false;
        }

        $user = $requirement->target->user;

        return UserSkill::query()
            ->where('user_id', $user->id)
            ->where('level', '>=', 3)
            ->whereHas('skill', function ($query) use ($skill): void {
                $query->where('parent_id', $skill->parent_id)
                    ->where('id', '!=', $skill->id);
            })
            ->exists();
    }
}
