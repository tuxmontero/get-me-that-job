<?php

use App\Models\ExamTopic;
use App\Models\PortfolioProject;
use App\Models\Story;
use App\Models\Target;
use App\Models\TopicMastery;
use App\Services\Domain\ReadinessIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns a hundred when every requirement is covered', function (): void {
    $target = Target::factory()->create();
    $target->requirements()->create([
        'description' => 'Linux',
        'type' => 'must_have',
        'target_level' => 3,
        'current_level' => 3,
        'weight' => 1,
        'status' => 'accepted',
    ]);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(100.0)
        ->and($report->mandatoryPenalty)->toBe(1.0);
});

it('penalises a mandatory requirement below the minimum level', function (): void {
    $target = Target::factory()->create();
    $target->requirements()->create([
        'description' => 'Production Kubernetes',
        'type' => 'must_have',
        'target_level' => 3,
        'current_level' => 0,
        'weight' => 1,
        'status' => 'accepted',
    ]);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(0.0)
        ->and($report->mandatoryPenalty)->toBe(0.6)
        ->and($report->hasMandatoryBelowMinimum)->toBeTrue();
});

it('computes partial experience coverage', function (): void {
    $target = Target::factory()->create();
    $target->requirements()->create([
        'description' => 'Terraform',
        'type' => 'nice_to_have',
        'target_level' => 4,
        'current_level' => 2,
        'weight' => 1,
        'status' => 'accepted',
    ]);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(50.0)
        ->and($report->weightedCoverage)->toBe(50.0);
});

it('blends knowledge mastery with experience', function (): void {
    $target = Target::factory()->create();
    $topic = ExamTopic::factory()->create();
    $requirement = $target->requirements()->create([
        'description' => 'Linux advanced',
        'type' => 'must_have',
        'target_level' => 2,
        'current_level' => 2,
        'weight' => 1,
        'status' => 'accepted',
    ]);
    $requirement->examTopics()->attach($topic);

    TopicMastery::query()->create([
        'user_id' => $target->user_id,
        'exam_topic_id' => $topic->id,
        'score' => 50,
        'estimated_level' => 1,
        'confidence' => 0.5,
        'evidence_count' => 4,
        'updated_at' => now(),
    ]);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(75.0)
        ->and($report->breakdown[0]['experience_coverage'])->toBe(100.0)
        ->and($report->breakdown[0]['knowledge_coverage'])->toBe(50.0);
});

it('treats an unassessed linked topic as zero knowledge', function (): void {
    $target = Target::factory()->create();
    $topic = ExamTopic::factory()->create();
    $requirement = $target->requirements()->create([
        'description' => 'Ceph',
        'type' => 'must_have',
        'target_level' => 2,
        'current_level' => 2,
        'weight' => 1,
        'status' => 'accepted',
    ]);
    $requirement->examTopics()->attach($topic);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(50.0)
        ->and($report->breakdown[0]['knowledge_coverage'])->toBe(0.0);
});

it('applies the mandatory penalty once to the weighted coverage', function (): void {
    $target = Target::factory()->create();
    $target->requirements()->create([
        'description' => 'Covered must-have',
        'type' => 'must_have',
        'target_level' => 3,
        'current_level' => 3,
        'weight' => 1,
        'status' => 'accepted',
    ]);
    $target->requirements()->create([
        'description' => 'Missing must-have',
        'type' => 'must_have',
        'target_level' => 3,
        'current_level' => 0,
        'weight' => 1,
        'status' => 'accepted',
    ]);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->weightedCoverage)->toBe(50.0)
        ->and($report->index)->toBe(30.0)
        ->and($report->coveredMandatoryCount)->toBe(1)
        ->and($report->mandatoryCount)->toBe(2);
});

it('measures narrative coverage with stories and projects', function (): void {
    $target = Target::factory()->create();
    $requirement = $target->requirements()->create([
        'description' => 'Incident response',
        'type' => 'must_have',
        'target_level' => 2,
        'current_level' => 2,
        'weight' => 1,
        'status' => 'accepted',
    ]);
    $story = Story::factory()->create(['user_id' => $target->user_id]);
    $project = PortfolioProject::factory()->create(['user_id' => $target->user_id]);

    $requirement->stories()->attach($story);
    $requirement->portfolioProjects()->attach($project);

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->narrativeCoverage)->toBe(100.0)
        ->and($report->coveredMandatoryCount)->toBe(1);
});

it('returns zero when there are no accepted requirements', function (): void {
    $target = Target::factory()->create();

    $report = app(ReadinessIndex::class)->calculate($target);

    expect($report->index)->toBe(0.0)
        ->and($report->requirementsCount)->toBe(0);
});
