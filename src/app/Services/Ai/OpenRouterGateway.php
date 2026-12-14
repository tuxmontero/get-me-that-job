<?php

namespace App\Services\Ai;

use App\Services\Ai\Exceptions\OpenRouterException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenRouterGateway implements LlmGateway
{
    public function chat(LlmRequest $request, ?string $apiKey = null): LlmResponse
    {
        $body = [
            'model' => $request->model,
            'messages' => $request->normalizedMessages(),
            'temperature' => $request->temperature,
            'max_tokens' => $request->maxTokens,
        ];

        if ($request->jsonSchema !== null) {
            $body['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'structured_result',
                    'strict' => true,
                    'schema' => $request->jsonSchema,
                ],
            ];
        }

        if ($request->webSearch !== null && $request->webSearch !== []) {
            $body['tools'] = [['type' => 'openrouter:web_search', 'parameters' => $request->webSearch]];
        }

        if ($request->privacyOnly || $request->zdr) {
            $body['provider'] = array_filter([
                'data_collection' => $request->privacyOnly ? 'deny' : null,
                'zdr' => $request->zdr ? true : null,
            ], fn (mixed $value): bool => $value !== null);
        }

        try {
            $response = $this->client($apiKey)->post('/chat/completions', $body);
        } catch (Throwable $exception) {
            throw new OpenRouterException('OpenRouter request failed: '.$exception->getMessage(), 0, $exception);
        }

        $this->assertSuccessful($response);

        $json = $response->json();
        $raw = is_array($json) ? $json : [];
        $content = data_get($raw, 'choices.0.message.content', '');

        if (is_array($content)) {
            $content = collect($content)->map(fn (mixed $part): string => is_array($part) ? (string) ($part['text'] ?? '') : (string) $part)->implode('');
        }

        $annotations = data_get($raw, 'choices.0.message.annotations', []);

        return new LlmResponse(
            content: (string) $content,
            model: (string) data_get($raw, 'model', $request->model),
            promptTokens: (int) data_get($raw, 'usage.prompt_tokens', 0),
            completionTokens: (int) data_get($raw, 'usage.completion_tokens', 0),
            costUsd: is_numeric(data_get($raw, 'usage.cost')) ? (float) data_get($raw, 'usage.cost') : null,
            raw: $raw,
            webResults: is_array($annotations) ? $annotations : [],
            provider: data_get($raw, 'provider'),
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function models(?string $apiKey = null): array
    {
        try {
            $response = $this->client($apiKey)->get('/models');
        } catch (Throwable $exception) {
            throw new OpenRouterException('OpenRouter models request failed: '.$exception->getMessage(), 0, $exception);
        }

        $this->assertSuccessful($response);
        $data = $response->json('data', []);

        if (! is_array($data)) {
            return [];
        }

        return array_values(array_filter($data, fn (mixed $model): bool => is_array($model)));
    }

    /** @return array<string, mixed> */
    public function keyInfo(string $apiKey): array
    {
        try {
            $response = $this->client($apiKey)->get('/key');
        } catch (Throwable $exception) {
            throw new OpenRouterException('OpenRouter key request failed: '.$exception->getMessage(), 0, $exception);
        }

        $this->assertSuccessful($response);

        return (array) $response->json('data', []);
    }

    protected function client(?string $apiKey): PendingRequest
    {
        $key = $apiKey ?? (string) config('gmtj.openrouter.api_key');

        if ($key === '') {
            throw new OpenRouterException('No OpenRouter API key is configured.');
        }

        return Http::baseUrl((string) config('gmtj.openrouter.base_url'))
            ->withToken($key)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('gmtj.openrouter.timeout', 180))
            ->withHeaders([
                'HTTP-Referer' => (string) config('gmtj.openrouter.referer'),
                'X-Title' => (string) config('gmtj.openrouter.title'),
            ]);
    }

    protected function assertSuccessful(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $message = (string) ($response->json('error.message') ?? $response->body());
        $message = mb_substr($message, 0, 500);

        throw new OpenRouterException("OpenRouter returned HTTP {$response->status()}: {$message}");
    }
}
