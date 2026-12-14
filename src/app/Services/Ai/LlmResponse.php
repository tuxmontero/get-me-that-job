<?php

namespace App\Services\Ai;

readonly class LlmResponse
{
    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, mixed>  $webResults
     */
    public function __construct(
        public string $content,
        public string $model,
        public int $promptTokens,
        public int $completionTokens,
        public ?float $costUsd,
        public array $raw,
        public array $webResults = [],
        public ?string $provider = null,
    ) {}

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
