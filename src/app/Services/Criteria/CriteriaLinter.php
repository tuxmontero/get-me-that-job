<?php

namespace App\Services\Criteria;

use Illuminate\Support\Str;

class CriteriaLinter
{
    public function lint(string $description, ?string $locale = null): LintResult
    {
        $locale ??= $this->detectLocale($description);
        $text = Str::lower($description);

        $vagueVerb = $this->findVagueVerb($text, $locale);
        $hasNumber = (bool) preg_match('/\b\d+(?:[.,]\d+)?\b/u', $text);
        $hasArtifact = $this->hasArtifact($text);
        $hasDate = $this->hasDate($text);

        $issues = [];
        $suggestions = [];

        if ($vagueVerb !== null) {
            $issues[] = trans('linter.issues.vague_verb', ['verb' => $vagueVerb], $locale);
            $suggestions[] = trans('linter.suggestions.verifiable_verb', [], $locale);
        }

        if (! $hasNumber) {
            $issues[] = trans('linter.issues.missing_number', [], $locale);
            $suggestions[] = trans('linter.suggestions.add_number', [], $locale);
        }

        if (! $hasArtifact) {
            $issues[] = trans('linter.issues.missing_artifact', [], $locale);
            $suggestions[] = trans('linter.suggestions.add_artifact', [], $locale);
        }

        if (! $hasDate) {
            $issues[] = trans('linter.issues.missing_date', [], $locale);
            $suggestions[] = trans('linter.suggestions.add_date', [], $locale);
        }

        $isVague = $vagueVerb !== null || (! $hasNumber && ! $hasArtifact && ! $hasDate);

        return new LintResult(
            description: $description,
            locale: $locale,
            isVague: $isVague,
            issues: $issues,
            suggestions: array_values(array_unique($suggestions)),
            suggestedRewrite: $isVague ? trans('linter.suggestions.rewrite', [], $locale) : '',
        );
    }

    protected function findVagueVerb(string $text, string $locale): ?string
    {
        $verbs = config("gmtj.linter.vague_verbs.{$locale}", []);

        foreach ($verbs as $verb) {
            if (preg_match('/(?<![\pL\pN])'.preg_quote($verb, '/').'(?![\pL\pN])/iu', $text) === 1) {
                return $verb;
            }
        }

        return null;
    }

    protected function hasArtifact(string $text): bool
    {
        foreach (config('gmtj.linter.artifact_terms', []) as $term) {
            if (preg_match('/(?<![\pL\pN])'.preg_quote((string) $term, '/').'(?![\pL\pN])/iu', $text) === 1) {
                return true;
            }
        }

        return (bool) preg_match('/(https?:\/\/|www\.)/iu', $text);
    }

    protected function hasDate(string $text): bool
    {
        if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/u', $text) === 1) {
            return true;
        }

        if (preg_match('/\b\d{1,2}\/\d{1,2}(?:\/\d{2,4})?\b/u', $text) === 1) {
            return true;
        }

        foreach (config('gmtj.linter.date_terms', []) as $term) {
            if (preg_match('/(?<![\pL\pN])'.preg_quote((string) $term, '/').'\s*\d+/iu', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    protected function detectLocale(string $text): string
    {
        if (preg_match('/[áéíóúñü¿¡]/iu', $text) === 1) {
            return 'es';
        }

        $spanishWords = [' el ', ' la ', ' los ', ' las ', ' de ', ' para ', ' con ', ' y ', ' del ', ' que '];
        $lower = ' '.Str::lower($text).' ';

        foreach ($spanishWords as $word) {
            if (str_contains($lower, $word)) {
                return 'es';
            }
        }

        return 'en';
    }
}
