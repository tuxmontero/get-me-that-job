<?php

namespace App\Services\Ai;

class JsonSchemaValidator
{
    /**
     * @param  array<string, mixed>  $schema
     * @return array<int, string>
     */
    public function validate(mixed $data, array $schema, string $path = '$'): array
    {
        $errors = [];
        $type = $schema['type'] ?? null;

        if ($type !== null && ! $this->matchesType($data, $type)) {
            return ["{$path} must be of type ".(is_array($type) ? implode('|', $type) : $type).'.'];
        }

        if (isset($schema['enum']) && is_array($schema['enum']) && ! in_array($data, $schema['enum'], true)) {
            $errors[] = "{$path} must be one of: ".implode(', ', array_map('strval', $schema['enum'])).'.';
        }

        if (is_array($data) && $this->isAssoc($data)) {
            $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];

            foreach ($required as $key) {
                if (! array_key_exists($key, $data)) {
                    $errors[] = "{$path}.{$key} is required.";
                }
            }

            $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];

            foreach ($data as $key => $value) {
                if (isset($properties[$key]) && is_array($properties[$key])) {
                    $errors = array_merge($errors, $this->validate($value, $properties[$key], "{$path}.{$key}"));
                } elseif (($schema['additionalProperties'] ?? true) === false) {
                    $errors[] = "{$path}.{$key} is not allowed.";
                }
            }
        }

        if (is_array($data) && array_is_list($data) && is_array($schema['items'] ?? null)) {
            foreach ($data as $index => $value) {
                $errors = array_merge($errors, $this->validate($value, $schema['items'], "{$path}[{$index}]"));
            }
        }

        if (is_int($data) || is_float($data)) {
            if (isset($schema['minimum']) && $data < $schema['minimum']) {
                $errors[] = "{$path} must be >= {$schema['minimum']}.";
            }

            if (isset($schema['maximum']) && $data > $schema['maximum']) {
                $errors[] = "{$path} must be <= {$schema['maximum']}.";
            }
        }

        return $errors;
    }

    protected function matchesType(mixed $data, mixed $type): bool
    {
        if (is_array($type)) {
            foreach ($type as $candidate) {
                if (is_string($candidate) && $this->matchesType($data, $candidate)) {
                    return true;
                }
            }

            return false;
        }

        return match ($type) {
            'object' => is_array($data) && $this->isAssoc($data),
            'array' => is_array($data) && array_is_list($data),
            'string' => is_string($data),
            'integer' => is_int($data),
            'number' => is_int($data) || is_float($data),
            'boolean' => is_bool($data),
            'null' => $data === null,
            default => true,
        };
    }

    /** @param array<mixed> $data */
    protected function isAssoc(array $data): bool
    {
        return $data !== [] && ! array_is_list($data);
    }
}
