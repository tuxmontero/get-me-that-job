<?php

namespace App\Services\Exams;

readonly class TopicMasteryResult
{
    public function __construct(
        public int $topicId,
        public float $score,
        public int $estimatedLevel,
        public float $confidence,
        public int $evidenceCount,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'topic_id' => $this->topicId,
            'score' => round($this->score, 2),
            'estimated_level' => $this->estimatedLevel,
            'confidence' => round($this->confidence, 3),
            'evidence_count' => $this->evidenceCount,
        ];
    }
}
