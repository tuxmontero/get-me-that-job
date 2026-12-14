<?php

namespace App\Services\Questions;

class ChassingMarkdownAdapter
{
    /**
     * @param  array<int, string>  $lines
     * @return array<int, array<string, mixed>>
     */
    public function parse(array $lines): array
    {
        $section = 'General';
        $items = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if (preg_match("/<a name='([^']+)'>([^<]+)<\/a>/i", $line, $matches) === 1) {
                $section = trim($matches[2], ': ');
            }

            if (! str_starts_with($line, '* ') || str_starts_with($line, '* [')) {
                continue;
            }

            $question = trim(preg_replace('/\s+/', ' ', trim(substr($line, 2))) ?? '');
            if (mb_strlen($question) < 12) {
                continue;
            }

            $items[] = [
                'topic' => $this->topic($section),
                'difficulty' => $this->difficulty($section),
                'type' => 'open',
                'language' => 'en',
                'prompt' => $question,
                'reference_answer' => null,
                'key_points' => [],
            ];
        }

        return $items;
    }

    protected function topic(string $section): string
    {
        $section = mb_strtolower($section);

        return match (true) {
            str_contains($section, 'network'), str_contains($section, 'dns') => 'skill.networking',
            str_contains($section, 'mysql'), str_contains($section, 'database') => 'skill.databases',
            str_contains($section, 'security') => 'skill.security',
            str_contains($section, 'devops'), str_contains($section, 'docker') => 'skill.containers',
            default => 'skill.linux',
        };
    }

    protected function difficulty(string $section): int
    {
        $section = mb_strtolower($section);

        return match (true) {
            str_contains($section, 'expert') => 4,
            str_contains($section, 'hard') => 3,
            str_contains($section, 'medium') => 2,
            default => 1,
        };
    }
}
