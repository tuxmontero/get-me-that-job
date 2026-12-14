<?php

namespace App\Services\Criteria;

readonly class LintResult
{
    /**
     * @param  array<int, string>  $issues
     * @param  array<int, string>  $suggestions
     */
    public function __construct(
        public string $description,
        public string $locale,
        public bool $isVague,
        public array $issues,
        public array $suggestions,
        public string $suggestedRewrite,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'locale' => $this->locale,
            'is_vague' => $this->isVague,
            'issues' => $this->issues,
            'suggestions' => $this->suggestions,
            'suggested_rewrite' => $this->suggestedRewrite,
        ];
    }
}
