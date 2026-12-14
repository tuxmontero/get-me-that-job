<?php

use App\Models\AiSetting;
use App\Models\BankQuestion;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\User;
use App\Services\Ai\AiRunner;
use App\Services\Ai\LlmGateway;
use App\Services\Ai\LlmResponse;
use App\Services\Exams\ExamEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\FakeLlmGateway;

uses(RefreshDatabase::class);

it('evaluates an open answer with an AI rubric and stores the breakdown', function (): void {
    Cache::flush();
    $user = User::factory()->create();
    AiSetting::query()->create(['user_id' => $user->id, 'api_key' => 'sk-test', 'model_fast' => 'openrouter/auto']);
    $question = BankQuestion::factory()->create([
        'type' => 'open',
        'prompt' => 'How do you troubleshoot a full disk?',
        'reference_answer' => 'Check df and inodes, find large files, check logs.',
        'key_points' => ['df', 'inodes', 'large files'],
    ]);
    $session = ExamSession::query()->create([
        'user_id' => $user->id,
        'mode' => 'fixed',
        'language' => 'en',
        'question_count' => 1,
        'started_at' => now(),
    ]);
    $answer = ExamAnswer::query()->create([
        'exam_session_id' => $session->id,
        'bank_question_id' => $question->id,
        'answer' => 'I run df, inspect inodes and find big logs.',
        'difficulty_at_time' => 2,
    ]);

    $fake = new FakeLlmGateway;
    $fake->chatResponses[] = new LlmResponse(json_encode([
        'score' => 4,
        'level' => 'advanced',
        'covered_points' => ['df', 'inodes'],
        'missing_points' => ['large files'],
        'misconceptions' => [],
        'feedback' => 'Good systematic answer; mention large files next time.',
        'follow_up' => 'What would you delete first and why?',
    ], JSON_THROW_ON_ERROR), 'openrouter/auto', 100, 40, 0.01, []);
    app()->instance(LlmGateway::class, $fake);

    $evaluator = app(ExamEvaluator::class);
    $run = $evaluator->queue($answer, $session);

    expect($run)->not->toBeNull();

    $run = app(AiRunner::class)->execute($run);
    $evaluator->apply($run, $answer->fresh());

    $answer->refresh();

    expect($answer->ai_score)->toBe(4.0)
        ->and($answer->rubric_breakdown['level'])->toBe('advanced')
        ->and($answer->missing_points)->toBe(['large files'])
        ->and($answer->follow_ups)->toHaveCount(1)
        ->and($answer->feedback)->toContain('Good systematic');
});

it('returns null when no AI key is configured', function (): void {
    $user = User::factory()->create();
    $question = BankQuestion::factory()->create(['type' => 'open']);
    $session = ExamSession::query()->create([
        'user_id' => $user->id,
        'mode' => 'fixed',
        'language' => 'en',
        'question_count' => 1,
        'started_at' => now(),
    ]);
    $answer = ExamAnswer::query()->create([
        'exam_session_id' => $session->id,
        'bank_question_id' => $question->id,
        'answer' => 'An answer',
        'difficulty_at_time' => 2,
    ]);

    expect(app(ExamEvaluator::class)->queue($answer, $session))->toBeNull();
});
