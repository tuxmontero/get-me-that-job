<?php

use App\Enums\GapStrategy;
use App\Enums\RequirementStatus;
use App\Enums\SkillCategory;
use App\Models\Gap;
use App\Models\Requirement;
use App\Models\Skill;
use App\Models\Target;
use App\Models\UserSkill;
use App\Services\Domain\GapCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function requirementForTarget(Target $target, array $attributes = []): Requirement
{
    return $target->requirements()->create(array_merge([
        'description' => 'Requirement',
        'type' => 'must_have',
        'origin' => 'job_description',
        'target_level' => 2,
        'weight' => 1,
        'status' => RequirementStatus::Accepted,
        'current_level' => 0,
    ], $attributes));
}

it('calculates weighted gaps, priorities and hours', function (): void {
    $target = Target::factory()->create();
    $skill = Skill::factory()->create();

    requirementForTarget($target, [
        'description' => 'Kubernetes in production',
        'skill_id' => $skill->id,
        'target_level' => 3,
        'current_level' => 1,
        'weight' => 2,
    ]);

    requirementForTarget($target, [
        'description' => 'Already covered',
        'target_level' => 2,
        'current_level' => 2,
    ]);

    requirementForTarget($target, [
        'description' => 'Nice to have',
        'type' => 'nice_to_have',
        'target_level' => 2,
        'current_level' => 0,
        'weight' => 1,
    ]);

    $report = app(GapCalculator::class)->calculate($target);

    $byDescription = collect($report->entries)->keyBy(fn ($entry): string => $entry->requirement->description);

    expect($report->requirementsCount)->toBe(3)
        ->and($report->mandatoryCount)->toBe(2)
        ->and($report->withGapCount)->toBe(2)
        ->and($report->totalGapScore)->toBe(6.0)
        ->and($report->totalEstimatedHours)->toBe(60.0)
        ->and($report->entries[0]->requirement->description)->toBe('Kubernetes in production')
        ->and($report->entries[0]->priorityRank)->toBe(1)
        ->and($report->entries[0]->strategy)->toBe(GapStrategy::BuildProject)
        ->and($byDescription['Already covered']->gapScore)->toBe(0.0)
        ->and($byDescription['Already covered']->strategy)->toBeNull();
});

it('persists gaps with target scope and removes closed gaps', function (): void {
    $target = Target::factory()->create();
    $requirement = requirementForTarget($target, ['target_level' => 2, 'current_level' => 0]);

    $report = app(GapCalculator::class)->sync($target);

    expect($report->withGapCount)->toBe(1)
        ->and(Gap::query()->count())->toBe(1);

    $gap = Gap::query()->firstOrFail();
    expect($gap->target_id)->toBe($target->id)
        ->and($gap->strategy)->toBe(GapStrategy::Practice)
        ->and($gap->priority_rank)->toBe(1);

    $requirement->update(['current_level' => 2]);
    app(GapCalculator::class)->sync($target);

    expect(Gap::query()->count())->toBe(0);
});

it('suggests reframing when adjacent experience exists', function (): void {
    $target = Target::factory()->create();
    $parent = Skill::factory()->create(['slug' => 'orchestration']);
    $sibling = Skill::factory()->create(['slug' => 'nomad', 'parent_id' => $parent->id]);
    $missing = Skill::factory()->create(['slug' => 'kubernetes', 'parent_id' => $parent->id]);

    UserSkill::query()->create([
        'user_id' => $target->user_id,
        'skill_id' => $sibling->id,
        'level' => 3,
    ]);

    requirementForTarget($target, [
        'description' => 'Kubernetes',
        'skill_id' => $missing->id,
        'target_level' => 2,
        'current_level' => 0,
    ]);

    $report = app(GapCalculator::class)->calculate($target);

    expect($report->entries[0]->strategy)->toBe(GapStrategy::ReframeExistingExperience)
        ->and($report->entries[0]->estimatedHours)->toBe(8.0);
});

it('uses the certification strategy for certification skills', function (): void {
    $target = Target::factory()->create();
    $certification = Skill::factory()->create([
        'slug' => 'cka',
        'category' => SkillCategory::Certification,
    ]);

    requirementForTarget($target, [
        'skill_id' => $certification->id,
        'target_level' => 2,
        'current_level' => 0,
    ]);

    $report = app(GapCalculator::class)->calculate($target);

    expect($report->entries[0]->strategy)->toBe(GapStrategy::Certify)
        ->and($report->entries[0]->estimatedHours)->toBe(60.0);
});

it('falls back to the linked user skill level when the requirement is not assessed', function (): void {
    $target = Target::factory()->create();
    $skill = Skill::factory()->create();
    UserSkill::query()->create([
        'user_id' => $target->user_id,
        'skill_id' => $skill->id,
        'level' => 3,
    ]);

    requirementForTarget($target, [
        'skill_id' => $skill->id,
        'current_level' => null,
        'target_level' => 3,
    ]);

    $report = app(GapCalculator::class)->calculate($target);

    expect($report->entries[0]->currentLevel)->toBe(3)
        ->and($report->entries[0]->gapScore)->toBe(0.0);
});
