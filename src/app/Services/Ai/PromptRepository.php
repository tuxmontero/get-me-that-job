<?php

namespace App\Services\Ai;

use App\Services\Ai\Exceptions\AiException;
use Illuminate\Support\Facades\File;

class PromptRepository
{
    public function prompt(string $task, string $version, string $locale): string
    {
        $path = $this->path($task, $version, $locale.'md');

        if (! File::exists($path)) {
            $path = $this->path($task, $version, 'en.md');
        }

        if (! File::exists($path)) {
            throw new AiException("Prompt not found: {$task}/{$version}/{$locale}.");
        }

        return (string) File::get($path);
    }

    /** @return array<string, mixed> */
    public function schema(string $task, string $version): array
    {
        $path = $this->path($task, $version, 'schema.json');

        if (! File::exists($path)) {
            throw new AiException("Schema not found: {$task}/{$version}.");
        }

        $decoded = json_decode((string) File::get($path), true);

        if (! is_array($decoded)) {
            throw new AiException("Invalid JSON schema: {$task}/{$version}.");
        }

        return $decoded;
    }

    public function latestVersion(string $task): string
    {
        $directories = File::directories((string) config('gmtj.prompts_path').'/'.$task);
        $versions = collect($directories)
            ->map(fn (string $path): string => basename($path))
            ->filter(fn (string $version): bool => preg_match('/^v\d+$/', $version) === 1)
            ->sortBy(fn (string $version): int => (int) substr($version, 1))
            ->values();

        if ($versions->isEmpty()) {
            throw new AiException("No versions found for prompt task [{$task}].");
        }

        return (string) $versions->last();
    }

    protected function path(string $task, string $version, string $file): string
    {
        return rtrim((string) config('gmtj.prompts_path'), '/')."/{$task}/{$version}/{$file}";
    }
}
