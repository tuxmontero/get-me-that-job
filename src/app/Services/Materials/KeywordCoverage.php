<?php

namespace App\Services\Materials;

use App\Models\Requirement;
use App\Models\Target;

class KeywordCoverage
{
    /** @var array<int, string> */
    protected array $stopwords = [
        'the', 'and', 'for', 'with', 'you', 'your', 'our', 'are', 'will', 'have', 'has', 'this', 'that',
        'from', 'into', 'about', 'their', 'they', 'them', 'who', 'what', 'when', 'where', 'how', 'job',
        'role', 'team', 'work', 'working', 'experience', 'years', 'plus', 'nice', 'must', 'should',
        'para', 'con', 'los', 'las', 'del', 'una', 'uno', 'por', 'que', 'como', 'mas', 'muy', 'ser',
        'sus', 'este', 'esta', 'estos', 'estas', 'sobre', 'entre', 'puesto', 'equipo', 'trabajo',
    ];

    /** @return array<string, mixed> */
    public function analyse(Target $target, string $content, string $locale = 'es'): array
    {
        $lower = mb_strtolower($content);
        $requirements = $target->requirements()
            ->whereIn('status', ['accepted', 'proposed'])
            ->with('skill')
            ->orderByDesc('weight')
            ->get();

        $present = [];
        $missing = [];
        $covered = 0;
        $weighted = 0.0;
        $weightTotal = 0.0;
        $mustTotal = 0;
        $mustCovered = 0;

        foreach ($requirements as $requirement) {
            $weight = max(0.01, (float) $requirement->weight);
            $weightTotal += $weight;
            $isMust = $requirement->type->value === 'must_have';
            $mustTotal += $isMust ? 1 : 0;

            $terms = $this->terms($requirement);
            $matches = array_values(array_filter($terms, fn (string $term): bool => str_contains($lower, $term)));
            $isCovered = $terms === [] ? false : $matches !== [];

            if ($isCovered) {
                $covered++;
                $weighted += $weight;
                $mustCovered += $isMust ? 1 : 0;
                $present[] = [
                    'requirement' => $requirement->description,
                    'matched' => array_values(array_unique($matches)),
                ];

                continue;
            }

            $missing[] = [
                'requirement' => $requirement->description,
                'terms' => array_values(array_slice($terms, 0, 6)),
                'must_have' => $isMust,
                'suggestion' => $isMust
                    ? __('materials.coverage.gap')
                    : __('materials.coverage.add_if_true'),
            ];
        }

        return [
            'percent' => $weightTotal > 0 ? round(($weighted / $weightTotal) * 100, 1) : 0.0,
            'requirement_percent' => $requirements->count() > 0 ? round(($covered / $requirements->count()) * 100, 1) : 0.0,
            'must_have_percent' => $mustTotal > 0 ? round(($mustCovered / $mustTotal) * 100, 1) : 0.0,
            'covered' => $covered,
            'total' => $requirements->count(),
            'present' => $present,
            'missing' => $missing,
            'locale' => $locale,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /** @return array<int, string> */
    public function terms(Requirement $requirement): array
    {
        $text = $requirement->description;

        if ($requirement->skill !== null) {
            $names = $requirement->skill->name;
            $text .= ' '.implode(' ', is_array($names) ? array_map('strval', $names) : [(string) $names]);
            $aliases = $requirement->skill->aliases;
            if (is_array($aliases)) {
                $text .= ' '.implode(' ', array_map('strval', $aliases));
            }
        }

        $words = preg_split('/[^\p{L}\p{N}+#.]+/u', mb_strtolower($text)) ?: [];
        $terms = [];

        foreach ($words as $word) {
            $word = trim($word, '.,;:()[]{}');
            if (mb_strlen($word) < 3 || in_array($word, $this->stopwords, true) || ctype_digit($word)) {
                continue;
            }
            $terms[$word] = true;
        }

        return array_keys($terms);
    }
}
