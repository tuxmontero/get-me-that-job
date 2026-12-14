<?php

namespace App\Services\Exams;

use Carbon\CarbonImmutable;

readonly class FsrsCardState
{
    public function __construct(
        public string $state = 'new',
        public ?int $step = 0,
        public ?float $stability = null,
        public ?float $difficulty = null,
        public ?CarbonImmutable $dueAt = null,
        public ?CarbonImmutable $lastReviewAt = null,
        public int $reps = 0,
        public int $lapses = 0,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            state: (string) ($data['state'] ?? 'new'),
            step: isset($data['step']) ? (int) $data['step'] : 0,
            stability: isset($data['stability']) ? (float) $data['stability'] : null,
            difficulty: isset($data['difficulty']) ? (float) $data['difficulty'] : null,
            dueAt: isset($data['due_at']) ? CarbonImmutable::parse($data['due_at']) : null,
            lastReviewAt: isset($data['last_review_at']) ? CarbonImmutable::parse($data['last_review_at']) : null,
            reps: (int) ($data['reps'] ?? 0),
            lapses: (int) ($data['lapses'] ?? 0),
        );
    }
}
