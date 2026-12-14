<?php

namespace App\Services\Ai;

readonly class LlmRequest
{
    /**
     * @param  array<int, LlmMessage|array{role: string, content: string}>  $messages
     * @param  array<string, mixed>|null  $jsonSchema
     * @param  array<string, mixed>|null  $webSearch
     */
    public function __construct(
        public string $model,
        public array $messages,
        public ?array $jsonSchema = null,
        public ?array $webSearch = null,
        public float $temperature = 0.2,
        public int $maxTokens = 4000,
        public bool $privacyOnly = true,
        public bool $zdr = false,
    ) {}

    /** @return array<int, array{role: string, content: string}> */
    public function normalizedMessages(): array
    {
        return array_map(
            fn (LlmMessage|array $message): array => $message instanceof LlmMessage ? $message->toArray() : $message,
            $this->messages,
        );
    }
}
