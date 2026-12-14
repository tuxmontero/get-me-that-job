<?php

namespace App\Services\Questions;

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\Flashcard;
use Symfony\Component\Yaml\Yaml;

class FlashcardImportService
{
    /**
     * @param  array{front?: int|string, back?: int|string, tags?: int|string, extra?: int|string}  $mapping
     * @return array{headers: array<int, string>, rows: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function preview(string $content, string $format, array $mapping = []): array
    {
        $items = $this->parse($content, $format, $mapping);
        $errors = [];

        foreach ($items as $index => $item) {
            if (trim((string) ($item['front'] ?? '')) === '') {
                $errors[] = __('cards.import.row_error', ['row' => $index + 1]);
            }
        }

        return [
            'headers' => $this->headers($content, $format),
            'rows' => array_slice($items, 0, 50),
            'errors' => $errors,
        ];
    }

    /**
     * @param  array{front?: int|string, back?: int|string, tags?: int|string, extra?: int|string}  $mapping
     */
    public function import(string $content, string $format, Deck $deck, array $mapping = []): int
    {
        $created = 0;

        foreach ($this->parse($content, $format, $mapping) as $item) {
            $front = trim((string) ($item['front'] ?? ''));

            if ($front === '') {
                continue;
            }

            $tags = $item['tags'] ?? [];
            if (is_string($tags)) {
                $tags = array_values(array_filter(preg_split('/[\s,]+/', $tags) ?: []));
            }

            Flashcard::query()->firstOrCreate(
                ['deck_id' => $deck->id, 'front' => $front, 'cloze_key' => null],
                [
                    'type' => FlashcardType::tryFrom((string) ($item['type'] ?? 'basic')) ?? FlashcardType::Basic,
                    'back' => (string) ($item['back'] ?? ''),
                    'extra' => isset($item['extra']) ? (string) $item['extra'] : null,
                    'tags' => is_array($tags) ? array_values($tags) : [],
                    'language' => (string) ($item['language'] ?? 'en'),
                    'origin' => 'imported',
                    'status' => 'active',
                ],
            );
            $created++;
        }

        return $created;
    }

    /**
     * @param  array{front?: int|string, back?: int|string, tags?: int|string, extra?: int|string}  $mapping
     * @return array<int, array<string, mixed>>
     */
    protected function parse(string $content, string $format, array $mapping): array
    {
        return match ($format) {
            'json' => $this->parseJson($content),
            'yaml' => $this->parseYaml($content),
            'markdown', 'md' => $this->parseMarkdown($content),
            'csv', 'tsv' => $this->parseDelimited($content, $format === 'tsv' ? "\t" : ',', $mapping),
            default => throw new \InvalidArgumentException("Unsupported flashcard format [{$format}]."),
        };
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseJson(string $content): array
    {
        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        $cards = is_array($data) && is_array($data['flashcards'] ?? null) ? $data['flashcards'] : (is_array($data) ? $data : []);

        return array_values(array_filter($cards, 'is_array'));
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseYaml(string $content): array
    {
        $data = Yaml::parse($content);
        $cards = is_array($data) && is_array($data['flashcards'] ?? null) ? $data['flashcards'] : [];

        return array_values(array_filter($cards, 'is_array'));
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseMarkdown(string $content): array
    {
        $blocks = preg_split('/\n\s*\n/', trim($content)) ?: [];
        $cards = [];

        foreach ($blocks as $block) {
            $parts = preg_split('/^---+$/m', $block, 2) ?: [];
            if (count($parts) === 2) {
                $front = preg_replace('/^#+\s*/', '', trim($parts[0])) ?? $parts[0];

                $cards[] = [
                    'front' => trim($front),
                    'back' => trim($parts[1]),
                ];
            }
        }

        return $cards;
    }

    /**
     * @param  array{front?: int|string, back?: int|string, tags?: int|string, extra?: int|string}  $mapping
     * @return array<int, array<string, mixed>>
     */
    protected function parseDelimited(string $content, string $delimiter, array $mapping): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($content)) ?: [];
        $header = str_getcsv((string) array_shift($lines), $delimiter);

        $indexes = [
            'front' => (int) ($mapping['front'] ?? 0),
            'back' => (int) ($mapping['back'] ?? 1),
            'tags' => (int) ($mapping['tags'] ?? 2),
            'extra' => isset($mapping['extra']) ? (int) $mapping['extra'] : -1,
        ];

        $cards = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, $delimiter);
            $cards[] = [
                'front' => $this->cell($cells, $indexes['front']),
                'back' => $this->cell($cells, $indexes['back']),
                'tags' => $this->cell($cells, $indexes['tags']),
                'extra' => $indexes['extra'] >= 0 ? $this->cell($cells, $indexes['extra']) : null,
                'type' => 'basic',
                'language' => 'en',
                'header' => $header,
            ];
        }

        return $cards;
    }

    /** @return array<int, string> */
    protected function headers(string $content, string $format): array
    {
        if (! in_array($format, ['csv', 'tsv'], true)) {
            return ['front', 'back', 'extra', 'tags'];
        }

        $first = preg_split('/\r\n|\n|\r/', trim($content))[0] ?? '';

        return str_getcsv($first, $format === 'tsv' ? "\t" : ',');
    }

    /** @param array<int, string|null> $cells */
    protected function cell(array $cells, int $index): ?string
    {
        return isset($cells[$index]) ? trim((string) $cells[$index]) : null;
    }
}
