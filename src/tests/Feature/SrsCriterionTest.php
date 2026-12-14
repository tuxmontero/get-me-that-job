<?php

use App\Enums\CriterionComparison;
use App\Enums\CriterionResult;
use App\Enums\CriterionType;
use App\Models\BankQuestion;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\Target;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\VerdictEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('evaluates due today and review count srs criteria', function (): void {
    $target = Target::factory()->create();
    $question = BankQuestion::factory()->create();
    $card = ReviewCard::factory()->create(['user_id' => $target->user_id, 'reviewable_id' => $question->id, 'due_at' => now()->subHour(), 'state' => 'review']);

    $due = $target->successCriteria()->create([
        'user_id' => $target->user_id,
        'target_id' => $target->id,
        'description' => 'No more than one pending review',
        'type' => CriterionType::Srs,
        'result' => CriterionResult::Pending,
        'target_value' => 1,
        'comparison' => CriterionComparison::Lte,
        'count_query' => ['metric' => 'due_today'],
    ]);

    $review = $target->successCriteria()->create([
        'user_id' => $target->user_id,
        'target_id' => $target->id,
        'description' => 'One mature card',
        'type' => CriterionType::Srs,
        'result' => CriterionResult::Pending,
        'target_value' => 1,
        'comparison' => CriterionComparison::Gte,
        'count_query' => ['metric' => 'review_count'],
    ]);

    $context = EvaluationContext::make($target->user, $target, now: now());
    $engine = app(VerdictEngine::class);

    expect($engine->criterionOutcome($due, $context)->result)->toBe(CriterionResult::Pass)
        ->and($engine->criterionOutcome($review, $context)->result)->toBe(CriterionResult::Pass);
});

it('evaluates seven day retention', function (): void {
    $target = Target::factory()->create();
    $question = BankQuestion::factory()->create();
    $card = ReviewCard::factory()->create(['user_id' => $target->user_id, 'reviewable_id' => $question->id]);

    ReviewLog::query()->create([
        'review_card_id' => $card->id,
        'rating' => 3,
        'state_before' => 'review',
        'state_after' => 'review',
        'elapsed_days' => 1,
        'scheduled_days' => 2,
        'duration_ms' => 100,
        'reviewed_at' => now()->subDay(),
    ]);
    ReviewLog::query()->create([
        'review_card_id' => $card->id,
        'rating' => 1,
        'state_before' => 'review',
        'state_after' => 'relearning',
        'elapsed_days' => 2,
        'scheduled_days' => 1,
        'duration_ms' => 100,
        'reviewed_at' => now(),
    ]);

    $criterion = $target->successCriteria()->create([
        'user_id' => $target->user_id,
        'target_id' => $target->id,
        'description' => 'Retention >= 50%',
        'type' => CriterionType::Srs,
        'result' => CriterionResult::Pending,
        'target_value' => 50,
        'partial_value' => 30,
        'comparison' => CriterionComparison::Gte,
        'count_query' => ['metric' => 'retention_7d'],
    ]);

    $outcome = app(VerdictEngine::class)->criterionOutcome(
        $criterion,
        EvaluationContext::make($target->user, $target, now: now()),
    );

    expect($outcome->result)->toBe(CriterionResult::Pass)
        ->and($outcome->measuredValue)->toBe(50.0);
});
