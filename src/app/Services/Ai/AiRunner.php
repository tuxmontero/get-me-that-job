<?php

namespace App\Services\Ai;

use App\Enums\AiRunStatus;
use App\Jobs\RunAiTask;
use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\Target;
use App\Models\User;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Exceptions\AiNotConfiguredException;
use App\Services\Ai\Exceptions\BudgetExceededException;
use App\Services\Ai\Exceptions\InvalidAiOutputException;
use Carbon\CarbonImmutable;
use Throwable;

class AiRunner
{
    public function __construct(
        protected LlmGateway $gateway,
        protected ModelCatalog $catalog,
        protected AiBudget $budget,
        protected AiCredential $credentials,
        protected JsonSchemaValidator $validator,
        protected JsonPayload $payloadParser,
    ) {}

    /**
     * @param  array<int, LlmMessage|array{role: string, content: string}>  $messages
     * @param  array<string, mixed>|null  $jsonSchema
     * @param  array<string, mixed>|null  $webSearch
     */
    public function queue(
        User $user,
        string $task,
        array $messages,
        ?Target $target = null,
        ?string $model = null,
        string $promptVersion = 'v1',
        ?array $jsonSchema = null,
        ?array $webSearch = null,
        bool $force = false,
    ): AiRun {
        $run = $this->createRun($user, $task, $messages, $target, $model, $promptVersion, $jsonSchema, $webSearch, $force);

        RunAiTask::dispatch($run->id)->onQueue('ai');

        return $run;
    }

    /**
     * @param  array<int, LlmMessage|array{role: string, content: string}>  $messages
     * @param  array<string, mixed>|null  $jsonSchema
     * @param  array<string, mixed>|null  $webSearch
     */
    public function createRun(
        User $user,
        string $task,
        array $messages,
        ?Target $target = null,
        ?string $model = null,
        string $promptVersion = 'v1',
        ?array $jsonSchema = null,
        ?array $webSearch = null,
        bool $force = false,
    ): AiRun {
        $apiKey = $this->credentials->keyFor($user);

        if ($apiKey === null) {
            throw new AiNotConfiguredException(__('ai.errors.not_configured'));
        }

        $setting = AiSetting::query()->where('user_id', $user->id)->first();
        $model = $model ?: $this->modelForTask($setting, $task);

        $normalized = array_map(
            fn (LlmMessage|array $message): array => $message instanceof LlmMessage ? $message->toArray() : $message,
            $messages,
        );

        $payload = [
            'messages' => $normalized,
            'json_schema' => $jsonSchema,
            'web_search' => $webSearch,
            'max_tokens' => (int) config('gmtj.ai.max_tokens', 4000),
            'temperature' => (float) config('gmtj.ai.temperature', 0.2),
            'privacy_only' => (bool) data_get($setting, 'provider_privacy_only', true),
            'zdr' => (bool) data_get($setting, 'provider_zdr', false),
            'force' => $force,
        ];

        $hash = hash('sha256', json_encode([$task, $model, $promptVersion, $normalized, $jsonSchema, $webSearch], JSON_THROW_ON_ERROR));
        $estimated = $this->catalog->estimate($model, (string) json_encode($normalized, JSON_THROW_ON_ERROR), (int) $payload['max_tokens'], $apiKey);

        $this->budget->assertCanSpend($user, $target, $estimated);

        return AiRun::query()->create([
            'user_id' => $user->id,
            'target_id' => $target?->id,
            'task' => $task,
            'model' => $model,
            'prompt_version' => $promptVersion,
            'input_hash' => $hash,
            'payload' => $payload,
            'estimated_cost_usd' => $estimated,
            'status' => AiRunStatus::Queued,
        ]);
    }

    public function execute(AiRun $run): AiRun
    {
        $run->refresh();

        if ($run->status === AiRunStatus::Cancelled || $run->status === AiRunStatus::Completed) {
            return $run;
        }

        $user = $run->user;

        if ($user === null) {
            return $this->fail($run, __('ai.errors.user_missing'), 0);
        }

        $apiKey = $this->credentials->keyFor($user);

        if ($apiKey === null) {
            return $this->fail($run, __('ai.errors.not_configured'), 0);
        }

        $payload = $run->payload ?? [];
        $force = (bool) ($payload['force'] ?? false);

        if (! $force) {
            $cached = AiRun::query()
                ->where('user_id', $run->user_id)
                ->where('task', $run->task)
                ->where('model', $run->model)
                ->where('prompt_version', $run->prompt_version)
                ->where('input_hash', $run->input_hash)
                ->where('id', '!=', $run->id)
                ->where('status', AiRunStatus::Completed->value)
                ->where('cached', false)
                ->latest('id')
                ->first();

            if ($cached !== null) {
                $run->update([
                    'status' => AiRunStatus::Completed,
                    'response' => $cached->response,
                    'web_results' => $cached->web_results,
                    'input_tokens' => $cached->input_tokens,
                    'output_tokens' => $cached->output_tokens,
                    'cost_usd' => 0,
                    'estimated_cost_usd' => 0,
                    'duration_ms' => 0,
                    'cached' => true,
                    'cache_source_id' => $cached->id,
                    'used_web_search' => $cached->used_web_search,
                    'error' => null,
                ]);

                return $run;
            }
        }

        try {
            $this->budget->assertCanSpend($user, $run->target, (float) $run->estimated_cost_usd);
        } catch (BudgetExceededException $exception) {
            return $this->fail($run, $exception->getMessage(), 0);
        }

        $run->update(['status' => AiRunStatus::Running]);
        $startedAt = CarbonImmutable::now();
        $messages = is_array($payload['messages'] ?? null) ? $payload['messages'] : [];
        $schema = is_array($payload['json_schema'] ?? null) ? $payload['json_schema'] : null;

        $promptTokens = 0;
        $completionTokens = 0;
        $cost = 0.0;
        $webResults = [];
        $content = '';
        $validationErrors = [];
        $attempt = 0;
        $parsed = null;

        try {
            for ($attempt = 0; $attempt <= 1; $attempt++) {
                $response = $this->gateway->chat(new LlmRequest(
                    model: (string) $run->model,
                    messages: $messages,
                    jsonSchema: $schema,
                    webSearch: is_array($payload['web_search'] ?? null) ? $payload['web_search'] : null,
                    temperature: (float) ($payload['temperature'] ?? 0.2),
                    maxTokens: (int) ($payload['max_tokens'] ?? 4000),
                    privacyOnly: (bool) ($payload['privacy_only'] ?? true),
                    zdr: (bool) ($payload['zdr'] ?? false),
                ), $apiKey);

                $promptTokens += $response->promptTokens;
                $completionTokens += $response->completionTokens;
                $cost += $response->costUsd ?? $this->catalog->estimate(
                    (string) $run->model,
                    (string) json_encode($messages),
                    $response->completionTokens,
                    $apiKey,
                );

                $content = $response->content;
                $webResults = array_merge($webResults, $response->webResults);
                $parsed = $schema !== null ? $this->payloadParser->decode($content) : null;
                $validationErrors = $schema === null
                    ? []
                    : ($parsed === null ? ['Response is not valid JSON.'] : $this->validator->validate($parsed, $schema));

                if ($validationErrors === []) {
                    break;
                }

                if ($attempt === 0) {
                    $messages[] = ['role' => 'assistant', 'content' => $content];
                    $messages[] = ['role' => 'user', 'content' => 'Your previous output was invalid: '.implode(' ', $validationErrors).' Return only a JSON object that matches the schema.'];
                }
            }

            if (count($validationErrors) > 0) {
                throw new InvalidAiOutputException('Invalid AI output: '.implode(' ', $validationErrors));
            }

            $run->update([
                'status' => AiRunStatus::Completed,
                'response' => ['parsed' => $parsed, 'content' => $content, 'provider' => $response->provider ?? null],
                'web_results' => $webResults,
                'input_tokens' => $promptTokens,
                'output_tokens' => $completionTokens,
                'cost_usd' => round($cost, 6),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'used_web_search' => is_array($payload['web_search'] ?? null),
                'error' => null,
            ]);
        } catch (Throwable $exception) {
            $this->fail($run, $exception->getMessage(), (int) $startedAt->diffInMilliseconds(now()), $promptTokens, $completionTokens, $cost);

            if ($exception instanceof AiException) {
                throw $exception;
            }
        }

        return $run->refresh();
    }

    public function cancel(AiRun $run): void
    {
        if (in_array($run->status, [AiRunStatus::Queued, AiRunStatus::Running], true)) {
            $run->update(['status' => AiRunStatus::Cancelled]);
        }
    }

    protected function modelForTask(?AiSetting $setting, string $task): string
    {
        $model = match ($task) {
            'CompanyResearcher', 'RoleResearcher', 'TechStackResearcher', 'InterviewProcessResearcher', 'CultureResearcher', 'CompensationResearcher' => $setting?->model_investigation,
            'RoadmapPlanner', 'GapAnalyzer', 'Interviewer', 'WeeklyCoach' => $setting?->model_planning,
            default => $setting?->model_fast,
        };

        return $model ?: (string) config('gmtj.ai.default_model', 'openrouter/auto');
    }

    protected function fail(AiRun $run, string $error, int $durationMs, int $promptTokens = 0, int $completionTokens = 0, float $cost = 0.0): AiRun
    {
        $run->update([
            'status' => AiRunStatus::Failed,
            'error' => mb_substr($error, 0, 2000),
            'duration_ms' => $durationMs,
            'input_tokens' => $promptTokens,
            'output_tokens' => $completionTokens,
            'cost_usd' => round($cost, 6),
        ]);

        return $run;
    }
}
