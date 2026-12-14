<?php

namespace App\Services\Questions;

readonly class QuestionImportPreview
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, string>  $topicSlugs
     * @param  array<int, string>  $duplicates
     */
    public function __construct(
        public string $format,
        public array $items,
        public array $topicSlugs,
        public array $duplicates,
    ) {}

    public function count(): int
    {
        return count($this->items);
    }

    /** @return array<int, array<string, mixed>> */
    public function sample(int $limit = 10): array
    {
        return array_slice($this->items, 0, $limit);
    }
}
