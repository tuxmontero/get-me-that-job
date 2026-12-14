<?php

use App\Enums\AiRunStatus;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\AiRunner;
use App\Services\Ai\Exceptions\AiNotConfiguredException;
use App\Services\Ai\Exceptions\BudgetExceededException;
use App\Services\Ai\Exceptions\InvalidAiOutputException;
use App\Services\Ai\LlmGateway;
use App\Services\Ai\LlmResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\FakeLlmGateway;

uses(RefreshDatabase::class);

function aiUser(array $setting = []): User
{
    $user = User::factory()->create();
    AiSetting::query()->create(array_merge([
        'user_id' => $user->id,
        'api_key' => 'sk-test',
        'model_fast' => 'openrouter/auto',
        'model_planning' => 'openrouter/auto',
        'model_investigation' => 'openrouter/auto',
    ], $setting));

    return $user;
}

beforeEach(function (): void {
    Cache::flush();
    $this->fake = new FakeLlmGateway;
    app()->instance(LlmGateway::class, $this->fake);
});

it('executes a structured run and records tokens, cost and response', function (): void {
    $user = aiUser();
    $this->fake->chatResponses[] = new LlmResponse('{"ok":true}', 'openrouter/auto', 40, 10, 0.012, []);

    $runner = app(AiRunner::class);
    $run = $runner->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Return ok.']], jsonSchema: [
        'type' => 'object',
        'required' => ['ok'],
        'properties' => ['ok' => ['type' => 'boolean']],
        'additionalProperties' => false,
    ]);

    expect($run->status)->toBe(AiRunStatus::Queued);

    $run = $runner->execute($run);

    expect($run->status)->toBe(AiRunStatus::Completed)
        ->and($run->input_tokens)->toBe(40)
        ->and($run->output_tokens)->toBe(10)
        ->and($run->cost_usd)->toBe(0.012)
        ->and(data_get($run->response, 'parsed.ok'))->toBeTrue()
        ->and($run->used_web_search)->toBeFalse();
});

it('caches an identical completed run without spending again', function (): void {
    $user = aiUser();
    $this->fake->chatResponses[] = new LlmResponse('{"ok":true}', 'openrouter/auto', 20, 5, 0.001, []);
    $runner = app(AiRunner::class);
    $schema = ['type' => 'object', 'required' => ['ok'], 'properties' => ['ok' => ['type' => 'boolean']]];

    $first = $runner->execute($runner->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Same input']], jsonSchema: $schema));
    $second = $runner->execute($runner->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Same input']], jsonSchema: $schema));

    expect($second->status)->toBe(AiRunStatus::Completed)
        ->and($second->cached)->toBeTrue()
        ->and($second->cost_usd)->toBe(0.0)
        ->and($second->cache_source_id)->toBe($first->id)
        ->and($this->fake->chatRequests)->toHaveCount(1);
});

it('retries once with the validation error and then succeeds', function (): void {
    $user = aiUser();
    $this->fake->chatResponses[] = new LlmResponse('not json', 'openrouter/auto', 10, 2, 0.001, []);
    $this->fake->chatResponses[] = new LlmResponse('{"ok":true}', 'openrouter/auto', 12, 3, 0.001, []);

    $runner = app(AiRunner::class);
    $run = $runner->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Return ok.']], jsonSchema: [
        'type' => 'object',
        'required' => ['ok'],
        'properties' => ['ok' => ['type' => 'boolean']],
    ]);

    $run = $runner->execute($run);

    expect($run->status)->toBe(AiRunStatus::Completed)
        ->and($this->fake->chatRequests)->toHaveCount(2)
        ->and($this->fake->chatRequests[1]->messages[2]['content'])->toContain('Your previous output was invalid');
});

it('fails after two invalid outputs', function (): void {
    $user = aiUser();
    $this->fake->chatResponses[] = new LlmResponse('bad', 'openrouter/auto', 10, 2, 0.001, []);
    $this->fake->chatResponses[] = new LlmResponse('still bad', 'openrouter/auto', 10, 2, 0.001, []);

    $runner = app(AiRunner::class);
    $run = $runner->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Return ok.']], jsonSchema: [
        'type' => 'object',
        'required' => ['ok'],
        'properties' => ['ok' => ['type' => 'boolean']],
    ]);

    expect(fn () => $runner->execute($run))->toThrow(InvalidAiOutputException::class);

    expect($run->fresh()->status)->toBe(AiRunStatus::Failed)
        ->and($run->fresh()->error)->toContain('Invalid AI output');
});

it('requires a configured API key and respects the budget', function (): void {
    $user = User::factory()->create();

    expect(fn () => app(AiRunner::class)->createRun($user, 'TestTask', [['role' => 'user', 'content' => 'Hi']]))
        ->toThrow(AiNotConfiguredException::class);

    $budgetUser = aiUser(['monthly_budget_usd' => 0.0000001]);

    expect(fn () => app(AiRunner::class)->createRun($budgetUser, 'TestTask', [['role' => 'user', 'content' => 'Hi']]))
        ->toThrow(BudgetExceededException::class);
});
