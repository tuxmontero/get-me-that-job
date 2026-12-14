<?php

namespace Tests\Support;

use App\Services\Ai\LlmGateway;
use App\Services\Ai\LlmRequest;
use App\Services\Ai\LlmResponse;
use Throwable;

class FakeLlmGateway implements LlmGateway
{
    /** @var array<int, LlmResponse|Throwable> */
    public array $chatResponses = [];

    /** @var array<int, LlmRequest> */
    public array $chatRequests = [];

    /** @var array<int, array<string, mixed>> */
    public array $models = [];

    /** @var array<string, mixed> */
    public array $key = ['limit' => 10, 'limit_remaining' => 7.5, 'usage' => 2.5, 'is_free_tier' => false];

    public function chat(LlmRequest $request, ?string $apiKey = null): LlmResponse
    {
        $this->chatRequests[] = $request;
        $next = array_shift($this->chatResponses);

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next instanceof LlmResponse
            ? $next
            : new LlmResponse('{}', $request->model, 10, 5, 0.001, []);
    }

    /** @return array<int, array<string, mixed>> */
    public function models(?string $apiKey = null): array
    {
        if ($this->models !== []) {
            return $this->models;
        }

        return [[
            'id' => 'openrouter/auto',
            'name' => 'Auto Router',
            'pricing' => ['prompt' => '0.000001', 'completion' => '0.000001'],
        ]];
    }

    /** @return array<string, mixed> */
    public function keyInfo(string $apiKey): array
    {
        return $this->key;
    }
}
