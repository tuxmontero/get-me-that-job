<?php

use App\Enums\CriterionComparison;
use App\Enums\CriterionEvidenceType;
use App\Enums\CriterionResult;
use App\Enums\CriterionType;
use App\Enums\Verdict;
use App\Models\CriterionEvidence;
use App\Models\CriterionRevision;
use App\Models\ExamTopic;
use App\Models\Story;
use App\Models\SuccessCriterion;
use App\Models\Target;
use App\Models\TopicMastery;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\VerdictEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function criterionFor(Target $target, array $attributes = []): SuccessCriterion
{
    return $target->successCriteria()->create(array_merge([
        'user_id' => $target->user_id,
        'target_id' => $target->id,
        'description' => 'Criterion',
        'type' => CriterionType::Deadline,
        'result' => CriterionResult::Pass,
        'is_mandatory' => false,
        'weight' => 1,
    ], $attributes));
}

function contextFor(Target $target, string $now = '2026-01-10'): EvaluationContext
{
    return EvaluationContext::make($target->user, $target, now: $now);
}

it('treats an unevaluated criterion as failed', function (): void {
    $target = Target::factory()->create();
    criterionFor($target, ['result' => CriterionResult::Pending]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect($outcome->criteria[0]->result)->toBe(CriterionResult::Fail)
        ->and($outcome->score)->toBe(0.0)
        ->and($outcome->verdict)->toBe(Verdict::Fail);
});

it('applies the exact 0.8, 0.5 and below thresholds', function (): void {
    $target = Target::factory()->create();
    $engine = app(VerdictEngine::class);
    $context = contextFor($target);

    criterionFor($target, ['weight' => 4, 'result' => CriterionResult::Pass]);
    criterionFor($target, ['weight' => 1, 'result' => CriterionResult::Fail]);
    expect($engine->evaluateItem($target, $context)->verdict)->toBe(Verdict::Pass);

    $targetTwo = Target::factory()->create();
    criterionFor($targetTwo, ['weight' => 1, 'result' => CriterionResult::Pass]);
    criterionFor($targetTwo, ['weight' => 1, 'result' => CriterionResult::Fail]);
    expect($engine->evaluateItem($targetTwo, contextFor($targetTwo))->verdict)->toBe(Verdict::Partial);

    $targetThree = Target::factory()->create();
    criterionFor($targetThree, ['weight' => 49, 'result' => CriterionResult::Pass]);
    criterionFor($targetThree, ['weight' => 51, 'result' => CriterionResult::Fail]);
    expect($engine->evaluateItem($targetThree, contextFor($targetThree))->verdict)->toBe(Verdict::Fail);
});

it('prevents PASS when a mandatory criterion fails', function (): void {
    $target = Target::factory()->create();
    criterionFor($target, ['weight' => 4, 'result' => CriterionResult::Pass]);
    criterionFor($target, ['weight' => 1, 'result' => CriterionResult::Fail, 'is_mandatory' => true]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect($outcome->score)->toBe(0.8)
        ->and($outcome->hasMandatoryFailure)->toBeTrue()
        ->and($outcome->verdict)->toBe(Verdict::Partial);
});

it('uses weights in the item score', function (): void {
    $target = Target::factory()->create();
    criterionFor($target, ['weight' => 2, 'result' => CriterionResult::Pass]);
    criterionFor($target, ['weight' => 1, 'result' => CriterionResult::Fail]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect(round($outcome->score, 4))->toBe(0.6667)
        ->and($outcome->verdict)->toBe(Verdict::Partial);
});

it('requires evidence for a binary evidence pass', function (): void {
    $target = Target::factory()->create();
    $criterion = criterionFor($target, ['type' => CriterionType::BinaryEvidence, 'result' => CriterionResult::Pass]);

    $engine = app(VerdictEngine::class);
    $context = contextFor($target);

    expect($engine->evaluateItem($target, $context)->criteria[0]->result)->toBe(CriterionResult::Fail);

    CriterionEvidence::factory()->create([
        'success_criterion_id' => $criterion->id,
        'type' => CriterionEvidenceType::Note,
        'value' => 'https://example.test/evidence',
        'attached_at' => now(),
    ]);

    expect($engine->evaluateItem($target->fresh(), $context)->criteria[0]->result)->toBe(CriterionResult::Pass);
});

it('evaluates numeric thresholds', function (): void {
    $target = Target::factory()->create();
    $engine = app(VerdictEngine::class);
    $context = contextFor($target);

    criterionFor($target, [
        'type' => CriterionType::NumericThreshold,
        'result' => CriterionResult::Pending,
        'measured_value' => 15,
        'target_value' => 20,
        'partial_value' => 35,
        'comparison' => CriterionComparison::Lte,
    ]);

    criterionFor($target, [
        'type' => CriterionType::NumericThreshold,
        'result' => CriterionResult::Pending,
        'measured_value' => 25,
        'target_value' => 20,
        'partial_value' => 35,
        'comparison' => CriterionComparison::Lte,
    ]);

    criterionFor($target, [
        'type' => CriterionType::NumericThreshold,
        'result' => CriterionResult::Pending,
        'measured_value' => 40,
        'target_value' => 20,
        'partial_value' => 35,
        'comparison' => CriterionComparison::Lte,
    ]);

    $outcome = $engine->evaluateItem($target, $context);
    $results = array_map(fn ($criterion): CriterionResult => $criterion->result, $outcome->criteria);

    expect($results)->toBe([CriterionResult::Pass, CriterionResult::Partial, CriterionResult::Fail]);
});

it('evaluates checklists and external confirmations', function (): void {
    $target = Target::factory()->create();
    $engine = app(VerdictEngine::class);
    $context = contextFor($target);

    criterionFor($target, [
        'type' => CriterionType::Checklist,
        'result' => CriterionResult::Pending,
        'measured_value' => 90,
        'target_value' => 100,
        'partial_value' => 60,
    ]);

    $external = criterionFor($target, [
        'type' => CriterionType::ExternalConfirmation,
        'result' => CriterionResult::Pending,
    ]);

    CriterionEvidence::factory()->create([
        'success_criterion_id' => $external->id,
        'type' => CriterionEvidenceType::Confirmation,
        'value' => 'Mentor confirmed the design review',
        'confirmed_by' => null,
        'attached_at' => now(),
    ]);

    $outcome = $engine->evaluateItem($target->fresh(), $context);

    expect($outcome->criteria[0]->result)->toBe(CriterionResult::Partial)
        ->and($outcome->criteria[1]->result)->toBe(CriterionResult::Fail);
});

it('downgrades a late deadline to partial', function (): void {
    $target = Target::factory()->create();
    criterionFor($target, [
        'type' => CriterionType::Deadline,
        'result' => CriterionResult::Pass,
        'deadline_at' => '2026-01-05',
    ]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target, '2026-01-10'));

    expect($outcome->criteria[0]->result)->toBe(CriterionResult::Partial);
});

it('runs a safe declarative count', function (): void {
    $target = Target::factory()->create();
    Story::factory()->count(2)->create(['user_id' => $target->user_id]);
    Story::factory()->create();

    criterionFor($target, [
        'type' => CriterionType::Count,
        'result' => CriterionResult::Pending,
        'target_value' => 2,
        'partial_value' => 1,
        'count_query' => ['entity' => 'stories'],
    ]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect($outcome->criteria[0]->result)->toBe(CriterionResult::Pass)
        ->and($outcome->criteria[0]->measuredValue)->toBe(2.0);
});

it('evaluates an ai rubric score', function (): void {
    $target = Target::factory()->create();
    $engine = app(VerdictEngine::class);

    criterionFor($target, [
        'type' => CriterionType::AiRubric,
        'result' => CriterionResult::Pending,
        'measured_value' => 4.1,
        'target_value' => 3.5,
        'partial_value' => 2.5,
        'settings' => ['rubric' => 'troubleshooting', 'version' => 1, 'model' => 'fake'],
    ]);

    expect($engine->evaluateItem($target, contextFor($target))->criteria[0]->result)->toBe(CriterionResult::Pass);
});

it('evaluates exam mastery across linked topics', function (): void {
    $target = Target::factory()->create();
    $topicA = ExamTopic::factory()->create();
    $topicB = ExamTopic::factory()->create();

    TopicMastery::query()->create([
        'user_id' => $target->user_id,
        'exam_topic_id' => $topicA->id,
        'score' => 80,
        'estimated_level' => 3,
        'confidence' => 0.8,
        'evidence_count' => 5,
        'updated_at' => now(),
    ]);

    TopicMastery::query()->create([
        'user_id' => $target->user_id,
        'exam_topic_id' => $topicB->id,
        'score' => 60,
        'estimated_level' => 2,
        'confidence' => 0.5,
        'evidence_count' => 3,
        'updated_at' => now(),
    ]);

    criterionFor($target, [
        'type' => CriterionType::ExamScore,
        'result' => CriterionResult::Pending,
        'target_value' => 70,
        'partial_value' => 60,
        'count_query' => ['topic_ids' => [$topicA->id, $topicB->id], 'aggregate' => 'min'],
    ]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect($outcome->criteria[0]->result)->toBe(CriterionResult::Partial)
        ->and($outcome->criteria[0]->measuredValue)->toBe(60.0);
});

it('marks moved goalposts', function (): void {
    $target = Target::factory()->create();
    $criterion = criterionFor($target, ['result' => CriterionResult::Pass]);

    CriterionRevision::factory()->create([
        'success_criterion_id' => $criterion->id,
        'before' => ['target_value' => 10],
        'after' => ['target_value' => 5],
        'reason' => 'Changed after the diagnosis',
    ]);

    $outcome = app(VerdictEngine::class)->evaluateItem($target->fresh(), contextFor($target));

    expect($outcome->hadMovedGoalposts)->toBeTrue()
        ->and($outcome->criteria[0]->hadRevision)->toBeTrue();
});

it('applies a justified override', function (): void {
    $target = Target::factory()->create();
    criterionFor($target, ['result' => CriterionResult::Fail]);

    $engine = app(VerdictEngine::class);
    $outcome = $engine->evaluateItems(collect([$target]), contextFor($target));
    $overridden = $engine->applyOverride($outcome, Verdict::Pass, 'Mentor accepted the evidence offline');

    expect($overridden->isOverride)->toBeTrue()
        ->and($overridden->verdict)->toBe(Verdict::Pass)
        ->and($overridden->originalVerdict)->toBe(Verdict::Fail)
        ->and($overridden->overrideReason)->toBe('Mentor accepted the evidence offline');
});

it('caps direct criteria at partial when a mandatory criterion fails', function (): void {
    $target = Target::factory()->create();

    $pass = criterionFor($target, ['weight' => 4, 'result' => CriterionResult::Pass]);
    $fail = criterionFor($target, ['weight' => 1, 'result' => CriterionResult::Fail, 'is_mandatory' => true]);

    $outcome = app(VerdictEngine::class)->evaluateCriteria(collect([$pass, $fail]), contextFor($target));

    expect($outcome->score)->toBe(0.8)
        ->and($outcome->verdict)->toBe(Verdict::Partial)
        ->and($outcome->hasMandatoryFailure)->toBeTrue();
});

it('fails an item without criteria', function (): void {
    $target = Target::factory()->create();

    $outcome = app(VerdictEngine::class)->evaluateItem($target, contextFor($target));

    expect($outcome->score)->toBe(0.0)->and($outcome->verdict)->toBe(Verdict::Fail);
});
