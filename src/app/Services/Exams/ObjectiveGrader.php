<?php

namespace App\Services\Exams;

use App\Enums\QuestionType;
use App\Models\BankQuestion;

class ObjectiveGrader
{
    public function grade(BankQuestion $question, mixed $answer): ObjectiveGrade
    {
        $expected = $question->correct_answer;

        return match ($question->type) {
            QuestionType::MultipleChoice => $this->gradeSingleChoice($answer, $expected),
            QuestionType::MultiSelect => $this->gradeMultiSelect($answer, $expected),
            QuestionType::TrueFalse => $this->gradeTrueFalse($answer, $expected),
            QuestionType::Command => $this->gradeCommand($answer, $expected),
            QuestionType::Ordering => $this->gradeOrdering($answer, $expected),
            default => new ObjectiveGrade(false, null, null, $answer, $expected, 'This question requires rubric grading.'),
        };
    }

    /** @param array<string, mixed>|null $expected */
    protected function gradeSingleChoice(mixed $answer, ?array $expected): ObjectiveGrade
    {
        $correct = $expected['correct'] ?? null;
        $value = is_array($answer) ? ($answer[0] ?? null) : $answer;
        $normalized = is_numeric($value) ? (int) $value : $value;

        if (! is_array($correct) || $correct === []) {
            return new ObjectiveGrade(true, false, 0.0, $normalized, $correct, 'The question has no valid answer key.');
        }

        $correctIndex = (int) $correct[0];
        $isCorrect = (int) $normalized === $correctIndex;

        return new ObjectiveGrade(true, $isCorrect, $isCorrect ? 1.0 : 0.0, $normalized, $correct);
    }

    /** @param array<string, mixed>|null $expected */
    protected function gradeMultiSelect(mixed $answer, ?array $expected): ObjectiveGrade
    {
        $correct = $expected['correct'] ?? [];
        $correct = is_array($correct) ? array_map('intval', $correct) : [];
        $given = is_array($answer) ? array_map('intval', $answer) : [];
        sort($correct);
        sort($given);
        $isCorrect = $correct === $given;

        return new ObjectiveGrade(true, $isCorrect, $isCorrect ? 1.0 : 0.0, $given, $correct);
    }

    /** @param array<string, mixed>|null $expected */
    protected function gradeTrueFalse(mixed $answer, ?array $expected): ObjectiveGrade
    {
        $correct = $this->toBool($expected['correct'] ?? null);
        $given = $this->toBool($answer);
        $isCorrect = $correct !== null && $given !== null && $correct === $given;

        return new ObjectiveGrade(true, $isCorrect, $isCorrect ? 1.0 : 0.0, $given, [$correct]);
    }

    /** @param array<string, mixed>|null $expected */
    protected function gradeCommand(mixed $answer, ?array $expected): ObjectiveGrade
    {
        $accepted = $expected['accepted'] ?? $expected['variants'] ?? [];
        $accepted = is_array($accepted) ? array_map(fn (mixed $value): string => $this->normalizeCommand((string) $value), $accepted) : [];
        $normalized = $this->normalizeCommand((string) $answer);
        $isCorrect = in_array($normalized, $accepted, true);

        return new ObjectiveGrade(true, $isCorrect, $isCorrect ? 1.0 : 0.0, $normalized, $accepted);
    }

    /** @param array<string, mixed>|null $expected */
    protected function gradeOrdering(mixed $answer, ?array $expected): ObjectiveGrade
    {
        $correct = $expected['correct'] ?? [];
        $correct = is_array($correct) ? array_values(array_map('intval', $correct)) : [];
        $given = is_array($answer) ? array_values(array_map('intval', $answer)) : [];
        $isCorrect = $correct === $given;

        return new ObjectiveGrade(true, $isCorrect, $isCorrect ? 1.0 : 0.0, $given, $correct);
    }

    protected function normalizeCommand(string $command): string
    {
        $command = trim($command);
        $command = preg_replace('/\s+/', ' ', $command) ?? $command;

        return mb_strtolower($command);
    }

    protected function toBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            return match (mb_strtolower(trim($value))) {
                'true', '1', 'yes', 'si', 'sí', 'verdadero' => true,
                'false', '0', 'no', 'falso' => false,
                default => null,
            };
        }

        return null;
    }
}
