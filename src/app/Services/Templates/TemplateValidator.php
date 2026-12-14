<?php

namespace App\Services\Templates;

use App\Enums\CriterionType;
use App\Enums\Difficulty;
use App\Enums\QuestionCategory;
use App\Enums\RoleFamily;
use App\Enums\SkillCategory;
use App\Support\BilingualText;
use InvalidArgumentException;

class TemplateValidator
{
    /**
     * @param  array<string, mixed>  $definition
     * @return array<int, string>
     */
    public function validate(array $definition): array
    {
        $errors = [];

        $required = ['slug', 'name', 'role_family', 'version'];

        if (! isset($definition['extends'])) {
            $required[] = 'phases';
        }

        foreach ($required as $key) {
            if (! array_key_exists($key, $definition)) {
                $errors[] = "Missing top-level key [{$key}].";
            }
        }

        if (! isset($definition['slug']) || ! is_string($definition['slug']) || $definition['slug'] === '') {
            $errors[] = 'The template slug must be a non-empty string.';
        }

        $this->bilingual($definition['name'] ?? null, 'name', $errors);

        if (isset($definition['role_family']) && ! RoleFamily::tryFrom((string) $definition['role_family'])) {
            $errors[] = 'The role_family is not a valid RoleFamily value.';
        }

        if (isset($definition['version']) && ! is_int($definition['version'])) {
            $errors[] = 'The version must be an integer.';
        }

        $phases = $definition['phases'] ?? null;

        if ($phases === null && isset($definition['extends'])) {
            // Phases are inherited from the parent template.
        } elseif (! is_array($phases) || $phases === []) {
            $errors[] = 'phases must contain at least one phase.';
        } else {
            foreach ($phases as $index => $phase) {
                $this->validatePhase($phase, "phases.{$index}", $errors);
            }
        }

        $this->validateSkills($definition['skills'] ?? [], 'skills', $errors);
        $this->validateLabs($definition['labs'] ?? [], $errors);
        $this->validateQuestionBank($definition['question_bank'] ?? [], $errors);
        $this->validateRubrics($definition['rubrics'] ?? [], $errors);
        $this->validateBilingualList($definition['behavioral_questions'] ?? [], 'behavioral_questions', $errors);
        $this->validateBilingualList($definition['questions_to_ask'] ?? [], 'questions_to_ask', $errors);
        $this->validateTaskTypes($definition['task_types'] ?? [], $errors);
        $this->validateCriterionExamples($definition['criterion_examples'] ?? [], $errors);

        return $errors;
    }

    /** @param array<string, mixed> $definition */
    public function validateOrFail(array $definition): void
    {
        $errors = $this->validate($definition);

        if ($errors !== []) {
            throw new InvalidArgumentException('Invalid template: '.implode(' ', $errors));
        }
    }

    /** @param array<int, string> $errors */
    protected function validatePhase(mixed $phase, string $path, array &$errors): void
    {
        if (! is_array($phase)) {
            $errors[] = "{$path} must be an object.";

            return;
        }

        $this->bilingual($phase['name'] ?? null, "{$path}.name", $errors);
        $this->bilingual($phase['focus'] ?? null, "{$path}.focus", $errors);
        $this->bilingual($phase['exit_criteria'] ?? null, "{$path}.exit_criteria", $errors);

        if (! isset($phase['order']) || ! is_int($phase['order'])) {
            $errors[] = "{$path}.order must be an integer.";
        }

        if (isset($phase['default_days']) && ! is_numeric($phase['default_days'])) {
            $errors[] = "{$path}.default_days must be numeric.";
        }
    }

    /** @param array<int, string> $errors */
    protected function validateSkills(mixed $skills, string $path, array &$errors): void
    {
        if (! is_array($skills)) {
            $errors[] = "{$path} must be an array.";

            return;
        }

        foreach ($skills as $index => $skill) {
            $itemPath = "{$path}.{$index}";

            if (! is_array($skill)) {
                $errors[] = "{$itemPath} must be an object.";

                continue;
            }

            if (! isset($skill['slug']) || ! is_string($skill['slug']) || $skill['slug'] === '') {
                $errors[] = "{$itemPath}.slug must be a non-empty string.";
            }

            $this->bilingual($skill['name'] ?? null, "{$itemPath}.name", $errors);

            if (! isset($skill['category']) || ! SkillCategory::tryFrom((string) $skill['category'])) {
                $errors[] = "{$itemPath}.category is invalid.";
            }

            if (isset($skill['aliases']) && ! is_array($skill['aliases'])) {
                $errors[] = "{$itemPath}.aliases must be an array.";
            }

            if (isset($skill['children'])) {
                $this->validateSkills($skill['children'], "{$itemPath}.children", $errors);
            }
        }
    }

    /** @param array<int, string> $errors */
    protected function validateLabs(mixed $labs, array &$errors): void
    {
        if (! is_array($labs)) {
            $errors[] = 'labs must be an array.';

            return;
        }

        foreach ($labs as $index => $lab) {
            $path = "labs.{$index}";

            if (! is_array($lab)) {
                $errors[] = "{$path} must be an object.";

                continue;
            }

            if (! isset($lab['key']) || ! is_string($lab['key'])) {
                $errors[] = "{$path}.key is required.";
            }

            $this->bilingual($lab['title'] ?? null, "{$path}.title", $errors);
            $this->bilingual($lab['description'] ?? null, "{$path}.description", $errors);
            $this->bilingual($lab['success_criterion'] ?? null, "{$path}.success_criterion", $errors);

            if (isset($lab['estimated_hours']) && ! is_numeric($lab['estimated_hours'])) {
                $errors[] = "{$path}.estimated_hours must be numeric.";
            }

            if (! isset($lab['covers']) || ! is_array($lab['covers'])) {
                $errors[] = "{$path}.covers must be an array.";
            }
        }
    }

    /** @param array<int, string> $errors */
    protected function validateQuestionBank(mixed $questions, array &$errors): void
    {
        if (! is_array($questions)) {
            $errors[] = 'question_bank must be an array.';

            return;
        }

        foreach ($questions as $index => $question) {
            $path = "question_bank.{$index}";

            if (! is_array($question)) {
                $errors[] = "{$path} must be an object.";

                continue;
            }

            if (! isset($question['category']) || ! QuestionCategory::tryFrom((string) $question['category'])) {
                $errors[] = "{$path}.category is invalid.";
            }

            if (! isset($question['difficulty']) || ! Difficulty::tryFrom((int) $question['difficulty'])) {
                $errors[] = "{$path}.difficulty is invalid.";
            }

            $this->bilingual($question['question'] ?? null, "{$path}.question", $errors);

            $points = $question['expected_points'] ?? null;

            if (BilingualText::isBilingual($points)) {
                if (! is_array($points['es']) || ! is_array($points['en']) || count($points['es']) !== count($points['en'])) {
                    $errors[] = "{$path}.expected_points must have the same number of es/en items.";
                }
            } elseif (! is_array($points)) {
                $errors[] = "{$path}.expected_points must be bilingual or an array.";
            }
        }
    }

    /** @param array<int, string> $errors */
    protected function validateRubrics(mixed $rubrics, array &$errors): void
    {
        if (! is_array($rubrics)) {
            $errors[] = 'rubrics must be an array.';

            return;
        }

        foreach ($rubrics as $index => $rubric) {
            $path = "rubrics.{$index}";

            if (! is_array($rubric)) {
                $errors[] = "{$path} must be an object.";

                continue;
            }

            if (! isset($rubric['key']) || ! is_string($rubric['key'])) {
                $errors[] = "{$path}.key is required.";
            }

            $this->bilingual($rubric['title'] ?? null, "{$path}.title", $errors);

            if (! isset($rubric['criteria']) || ! is_array($rubric['criteria'])) {
                $errors[] = "{$path}.criteria must be an array.";
            } else {
                foreach ($rubric['criteria'] as $criterionIndex => $criterion) {
                    if (! is_array($criterion)) {
                        $errors[] = "{$path}.criteria.{$criterionIndex} must be an object.";
                    } elseif (! isset($criterion['es'], $criterion['en']) || ! is_string($criterion['es']) || ! is_string($criterion['en'])) {
                        $errors[] = "{$path}.criteria.{$criterionIndex} must contain es and en strings.";
                    }
                }
            }
        }
    }

    /** @param array<int, string> $errors */
    protected function validateTaskTypes(mixed $types, array &$errors): void
    {
        if (! is_array($types)) {
            $errors[] = 'task_types must be an array.';

            return;
        }

        foreach ($types as $index => $type) {
            if (! is_array($type) || ! isset($type['key'])) {
                $errors[] = "task_types.{$index} must contain a key.";

                continue;
            }

            $this->bilingual($type['name'] ?? null, "task_types.{$index}.name", $errors);
        }
    }

    /** @param array<int, string> $errors */
    protected function validateCriterionExamples(mixed $examples, array &$errors): void
    {
        if (! is_array($examples)) {
            $errors[] = 'criterion_examples must be an array.';

            return;
        }

        foreach ($examples as $index => $example) {
            if (! is_array($example) || ! isset($example['type']) || ! CriterionType::tryFrom((string) $example['type'])) {
                $errors[] = "criterion_examples.{$index}.type is invalid.";

                continue;
            }

            $this->bilingual($example['description'] ?? null, "criterion_examples.{$index}.description", $errors);
        }
    }

    /**
     * @param  array<int, string>  $errors
     * @param  array<int, string>  $nestedKeys
     */
    protected function validateBilingualList(mixed $values, string $path, array &$errors, array $nestedKeys = []): void
    {
        if (! is_array($values)) {
            $errors[] = "{$path} must be an array.";

            return;
        }

        foreach ($values as $index => $value) {
            if ($nestedKeys === [] && ! BilingualText::isBilingual($value)) {
                $errors[] = "{$path}.{$index} must contain es and en strings.";
            }
        }
    }

    /** @param array<int, string> $errors */
    protected function bilingual(mixed $value, string $path, array &$errors): void
    {
        if (! BilingualText::isBilingual($value)) {
            $errors[] = "{$path} must contain both es and en strings.";
        }
    }
}
