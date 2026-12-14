<?php

namespace App\Services\Exams;

class FlashcardGrader
{
    public function grade(string $expected, string $given): bool
    {
        $expected = $this->normalize($expected);
        $given = $this->normalize($given);

        if ($expected === '' || $given === '') {
            return false;
        }

        if ($expected === $given) {
            return true;
        }

        similar_text($expected, $given, $percent);

        return $percent >= 85.0;
    }

    protected function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value, " .,;:!?\t\n\r");
    }
}
