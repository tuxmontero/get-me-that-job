<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

class ModelCatalog
{
    public function __construct(protected LlmGateway $gateway) {}

    /** @return array<int, array<string, mixed>> */
    public function models(?string $apiKey = null): array
    {
        $cacheKey = 'openrouter.models.'.sha1((string) $apiKey);

        /** @var array<int, array<string, mixed>> $models */
        $models = Cache::remember(
            $cacheKey,
            (int) config('gmtj.ai.cache_ttl_seconds', 86400),
            fn (): array => $this->gateway->models($apiKey),
        );

        return $models;
    }

    public function forget(?string $apiKey = null): void
    {
        Cache::forget('openrouter.models.'.sha1((string) $apiKey));
    }

    /** @return array<string, string> */
    public function options(?string $apiKey = null): array
    {
        return collect($this->models($apiKey))
            ->filter(fn (mixed $model): bool => is_array($model) && isset($model['id']))
            ->mapWithKeys(fn (array $model): array => [
                (string) $model['id'] => (string) ($model['name'] ?? $model['id']),
            ])
            ->all();
    }

    /** @return array{prompt: float, completion: float} */
    public function pricing(string $model, ?string $apiKey = null): array
    {
        $record = collect($this->models($apiKey))->firstWhere('id', $model);

        if (! is_array($record)) {
            return [
                'prompt' => (float) config('gmtj.ai.fallback_prompt_price', 0.000005),
                'completion' => (float) config('gmtj.ai.fallback_completion_price', 0.000015),
            ];
        }

        $pricing = is_array($record['pricing'] ?? null) ? $record['pricing'] : [];

        return [
            'prompt' => max(0.0, (float) ($pricing['prompt'] ?? 0)),
            'completion' => max(0.0, (float) ($pricing['completion'] ?? 0)),
        ];
    }

    public function estimate(string $model, string $text, int $maxTokens, ?string $apiKey = null): float
    {
        $pricing = $this->pricing($model, $apiKey);
        $promptTokens = max(1, (int) ceil(mb_strlen($text) / 4));

        return max(0.0, ($promptTokens * $pricing['prompt']) + ($maxTokens * $pricing['completion']));
    }
}
