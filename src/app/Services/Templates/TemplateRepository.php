<?php

namespace App\Services\Templates;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class TemplateRepository
{
    public function __construct(protected TemplateValidator $validator) {}

    /** @return Collection<string, array<string, mixed>> */
    public function all(): Collection
    {
        $path = (string) config('gmtj.templates_path');
        $templates = collect();

        foreach (File::glob($path.'/*.yaml') as $file) {
            try {
                $definition = Yaml::parseFile($file);
            } catch (ParseException $exception) {
                throw new RuntimeException("Invalid YAML in {$file}: ".$exception->getMessage(), 0, $exception);
            }

            if (! is_array($definition) || ! isset($definition['slug'])) {
                throw new RuntimeException("Template {$file} has no slug.");
            }

            $this->validator->validateOrFail($definition);
            $templates[(string) $definition['slug']] = $definition;
        }

        return $templates;
    }

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        return $this->all()->get($slug);
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        $path = (string) config('gmtj.templates_path');
        $errors = [];

        foreach (File::glob($path.'/*.yaml') as $file) {
            try {
                $definition = Yaml::parseFile($file);
            } catch (ParseException $exception) {
                $errors[basename($file)] = [$exception->getMessage()];

                continue;
            }

            if (! is_array($definition) || ! isset($definition['slug'])) {
                $errors[basename($file)] = ['Template has no slug.'];

                continue;
            }

            $fileErrors = $this->validator->validate($definition);

            if ($fileErrors !== []) {
                $errors[basename($file)] = $fileErrors;
            }
        }

        return $errors;
    }
}
