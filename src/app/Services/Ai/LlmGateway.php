<?php

namespace App\Services\Ai;

interface LlmGateway
{
    public function chat(LlmRequest $request, ?string $apiKey = null): LlmResponse;

    /** @return array<int, array<string, mixed>> */
    public function models(?string $apiKey = null): array;

    /** @return array<string, mixed> */
    public function keyInfo(string $apiKey): array;
}
