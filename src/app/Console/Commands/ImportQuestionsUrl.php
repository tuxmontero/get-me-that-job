<?php

namespace App\Console\Commands;

use App\Services\Questions\QuestionImportService;
use App\Services\Questions\SafeUrl;
use Illuminate\Console\Command;

class ImportQuestionsUrl extends Command
{
    protected $signature = 'gmtj:questions:import-url {url} {--format=auto} {--license=unknown} {--redistributable=false} {--dry-run}';

    protected $description = 'Preview or import questions from a safe http(s) URL';

    public function handle(SafeUrl $safeUrl, QuestionImportService $importer): int
    {
        $url = (string) $this->argument('url');

        try {
            $safeUrl->assertSafe($url);
            $content = $safeUrl->fetch($url);
            $preview = $importer->preview($content, (string) $this->option('format'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Format: {$preview->format} · questions: {$preview->count()} · duplicate hashes: ".count($preview->duplicates));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $created = $importer->import(
            $preview,
            parse_url($url, PHP_URL_HOST) ?: 'imported',
            $url,
            (string) $this->option('license'),
            (bool) $this->option('redistributable'),
        );

        $this->info("Imported {$created} questions.");

        return self::SUCCESS;
    }
}
