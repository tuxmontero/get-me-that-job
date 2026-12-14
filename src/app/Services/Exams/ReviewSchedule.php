<?php

namespace App\Services\Exams;

use Carbon\CarbonImmutable;

readonly class ReviewSchedule
{
    public function __construct(
        public float $easeFactor,
        public int $intervalDays,
        public int $repetitions,
        public float $stability,
        public float $difficulty,
        public CarbonImmutable $dueAt,
        public int $lapses,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'ease_factor' => round($this->easeFactor, 2),
            'interval_days' => $this->intervalDays,
            'repetitions' => $this->repetitions,
            'stability' => round($this->stability, 2),
            'difficulty' => round($this->difficulty, 2),
            'due_at' => $this->dueAt->toDateTimeString(),
            'lapses' => $this->lapses,
        ];
    }
}
