<?php

namespace App\Services\Exams;

use Carbon\CarbonImmutable;

readonly class FsrsReviewResult
{
    public function __construct(
        public string $state,
        public ?int $step,
        public float $stability,
        public float $difficulty,
        public CarbonImmutable $dueAt,
        public int $intervalDays,
        public int $elapsedDays,
        public int $reps,
        public int $lapses,
        public string $stateBefore,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'step' => $this->step,
            'stability' => $this->stability,
            'difficulty' => $this->difficulty,
            'due_at' => $this->dueAt->toDateTimeString(),
            'interval_days' => $this->intervalDays,
            'elapsed_days' => $this->elapsedDays,
            'reps' => $this->reps,
            'lapses' => $this->lapses,
            'state_before' => $this->stateBefore,
        ];
    }
}
