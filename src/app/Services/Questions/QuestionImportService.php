<?php

namespace App\Services\Questions;

use App\Enums\AnswerOrigin;
use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Models\QuestionSource;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

class QuestionImportService
{
    public function preview(string $content, string $format = 'auto'): QuestionImportPreview
    {
        $format = $format === 'auto' ? $this->detectFormat($content) : $format;
        $items = match ($format) {
            'yaml' => $this->parseYaml($content),
            'json' => $this->parseJson($content),
            'csv', 'tsv' => $this->parseDelimited($content, $format === 'tsv' ? "\t" : ','),
            'markdown', 'md' => $this->parseMarkdown($content),
            default => throw new \InvalidArgumentException("Unsupported import format [{$format}]."),
        };

        $topicSlugs = [];
        $duplicates = [];

        foreach ($items as $item) {
            $topicSlug = (string) ($item['topic'] ?? '');
            if ($topicSlug !== '') {
                $topicSlugs[$topicSlug] = $topicSlug;
            }

            $hash = $this->hash($item);
            if (BankQuestion::query()->where('content_hash', $hash)->exists()) {
                $duplicates[] = $hash;
            }
        }

        return new QuestionImportPreview($format, $items, array_values($topicSlugs), $duplicates);
    }

    public function import(QuestionImportPreview $preview, string $sourceName, ?string $url = null, string $license = 'unknown', bool $redistributable = false): int
    {
        $source = QuestionSource::query()->firstOrCreate(
            ['slug' => Str::slug($sourceName)],
            [
                'name' => $sourceName,
                'url' => $url,
                'license' => $license,
                'redistributable' => $redistributable,
                'allows_derivatives' => false,
                'enabled' => true,
            ],
        );

        $created = 0;

        foreach ($preview->items as $item) {
            $hash = $this->hash($item);
            if (BankQuestion::query()->where('content_hash', $hash)->exists()) {
                continue;
            }

            $difficulty = Difficulty::tryFrom((int) ($item['difficulty'] ?? 2));
            $topic = ExamTopic::query()->firstOrCreate(
                ['slug' => (string) ($item['topic'] ?? 'imported')],
                [
                    'name' => ['es' => Str::headline((string) ($item['topic'] ?? 'imported')), 'en' => Str::headline((string) ($item['topic'] ?? 'imported'))],
                    'description' => ['es' => 'Tema importado.', 'en' => 'Imported topic.'],
                ],
            );

            $question = BankQuestion::query()->create([
                'question_source_id' => $source->id,
                'external_ref' => $item['external_ref'] ?? null,
                'difficulty' => $difficulty !== null ? $difficulty->value : 2,
                'type' => QuestionType::tryFrom((string) ($item['type'] ?? 'open')) ?? QuestionType::Open,
                'language' => (string) ($item['language'] ?? 'en'),
                'prompt' => (string) ($item['prompt'] ?? ''),
                'options' => is_array($item['options'] ?? null) ? $item['options'] : null,
                'correct_answer' => is_array($item['correct'] ?? null) ? ['correct' => $item['correct']] : null,
                'reference_answer' => $item['reference_answer'] ?? null,
                'key_points' => is_array($item['key_points'] ?? null) ? $item['key_points'] : null,
                'explanation' => $item['explanation'] ?? null,
                'references' => is_array($item['references'] ?? null) ? $item['references'] : null,
                'answer_origin' => AnswerOrigin::Source,
                'status' => QuestionStatus::Active,
                'content_hash' => $hash,
            ]);

            $question->topics()->syncWithoutDetaching([$topic->id]);
            $created++;
        }

        $source->update(['last_imported_at' => now()]);

        return $created;
    }

    protected function detectFormat(string $content): string
    {
        $trim = ltrim($content);

        if (str_starts_with($trim, '{') || str_starts_with($trim, '[')) {
            return 'json';
        }

        if (str_contains($content, 'questions:') || str_starts_with($trim, '---')) {
            return 'yaml';
        }

        if (str_contains($content, 'Q:') || str_contains($content, 'Pregunta:') || str_starts_with($trim, '#')) {
            return 'markdown';
        }

        return 'csv';
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseYaml(string $content): array
    {
        $data = Yaml::parse($content);
        $questions = is_array($data) && is_array($data['questions'] ?? null) ? $data['questions'] : [];

        return array_values(array_filter($questions, fn (mixed $item): bool => is_array($item) && filled($item['prompt'] ?? null)));
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseJson(string $content): array
    {
        $data = json_decode($content, true);
        $questions = is_array($data) && is_array($data['questions'] ?? null) ? $data['questions'] : (is_array($data) ? $data : []);

        return array_values(array_filter($questions, fn (mixed $item): bool => is_array($item) && filled($item['prompt'] ?? null)));
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseDelimited(string $content, string $delimiter): array
    {
        $lines = array_values(array_filter(preg_split('/\R/', trim($content)) ?: []));
        if (count($lines) < 2) {
            return [];
        }

        $headers = array_map('trim', str_getcsv(array_shift($lines), $delimiter));
        $items = [];

        foreach ($lines as $line) {
            $values = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? null;
            }

            if (isset($row['correct']) && is_string($row['correct'])) {
                $row['correct'] = array_map('intval', array_filter(array_map('trim', explode(',', $row['correct']))));
            }

            if (filled($row['prompt'] ?? null)) {
                $items[] = $row;
            }
        }

        return $items;
    }

    /** @return array<int, array<string, mixed>> */
    protected function parseMarkdown(string $content): array
    {
        $items = [];
        $blocks = preg_split('/\n\s*\n/', $content) ?: [];

        foreach ($blocks as $block) {
            if (preg_match('/^(?:Q|Pregunta):\s*(.+?)\n(?:A|Respuesta):\s*(.+)$/is', trim($block), $matches) === 1) {
                $items[] = [
                    'topic' => 'imported',
                    'difficulty' => 2,
                    'type' => 'open',
                    'language' => str_contains($matches[1], '¿') ? 'es' : 'en',
                    'prompt' => trim($matches[1]),
                    'reference_answer' => trim($matches[2]),
                ];
            }
        }

        return $items;
    }

    /** @param array<string, mixed> $item */
    protected function hash(array $item): string
    {
        return hash('sha256', Str::lower(trim((string) ($item['language'] ?? 'en')).'|'.trim((string) ($item['prompt'] ?? ''))));
    }
}
