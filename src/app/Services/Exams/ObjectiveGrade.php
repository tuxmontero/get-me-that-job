<?php

namespace App\Services\Exams;

readonly class ObjectiveGrade
{
    public function __construct(
        public bool $graded,
        public ?bool $isCorrect,
        public ?float $score,
        public mixed $normalizedAnswer,
        public mixed $expected,
        public string $note = '',
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'graded' => $this->graded,
            'is_correct' => $this->isCorrect,
            'score' => $this->score,
            'normalized_answer' => $this->normalizedAnswer,
            'expected' => $this->expected,
            'note' => $this->note,
        ];
    }
}
