<?php

namespace App\Services\Ai;

readonly class LlmMessage
{
    public function __construct(public string $role, public string $content) {}

    /** @return array{role: string, content: string} */
    public function toArray(): array
    {
        return ['role' => $this->role, 'content' => $this->content];
    }
}
