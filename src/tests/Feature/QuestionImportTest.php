<?php

use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Models\QuestionSource;
use App\Services\Questions\QuestionImportService;
use App\Services\Questions\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('rejects private, loopback and metadata URLs', function (): void {
    $safe = app(SafeUrl::class);

    foreach (['http://127.0.0.1/a', 'http://10.0.0.2/b', 'http://169.254.169.254/latest', 'http://localhost/c', 'file:///etc/passwd'] as $url) {
        expect(fn () => $safe->assertSafe($url))->toThrow(InvalidArgumentException::class);
    }
});

it('rejects a redirect to a private address', function (): void {
    Http::fake([
        'https://public.example/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest']),
    ]);

    expect(fn () => app(SafeUrl::class)->fetch('https://public.example/questions'))
        ->toThrow(InvalidArgumentException::class);
});

it('previews YAML, JSON, CSV and Markdown formats', function (): void {
    $importer = app(QuestionImportService::class);

    $yaml = "questions:\n  - topic: linux\n    difficulty: 2\n    type: open\n    language: en\n    prompt: What is an inode?\n    reference_answer: File metadata.\n";
    $json = json_encode(['questions' => [['topic' => 'linux', 'prompt' => 'What is a process?', 'language' => 'en']]], JSON_THROW_ON_ERROR);
    $csv = "topic,difficulty,type,language,prompt,reference_answer\nlinux,2,open,en,What is load average?,Runnable tasks.\n";
    $markdown = "Q: What is SIGTERM?\nA: A graceful termination signal.\n\nQ: What is SIGKILL?\nA: A forceful termination signal.";

    expect($importer->preview($yaml)->format)->toBe('yaml')
        ->and($importer->preview($yaml)->count())->toBe(1)
        ->and($importer->preview($json)->count())->toBe(1)
        ->and($importer->preview($csv)->count())->toBe(1)
        ->and($importer->preview($markdown)->count())->toBe(2);
});

it('imports questions, creates topics, deduplicates and preserves license metadata', function (): void {
    $importer = app(QuestionImportService::class);
    $content = "questions:\n  - topic: linux.processes\n    difficulty: 2\n    type: open\n    language: en\n    prompt: What is a zombie process?\n    reference_answer: A finished process awaiting reaping.\n";
    $preview = $importer->preview($content);

    $created = $importer->import($preview, 'My private pool', 'https://example.test/pool', 'personal-use', false);

    expect($created)->toBe(1)
        ->and(BankQuestion::query()->count())->toBe(1)
        ->and(ExamTopic::query()->where('slug', 'linux.processes')->exists())->toBeTrue()
        ->and(QuestionSource::query()->firstOrFail()->redistributable)->toBeFalse()
        ->and(QuestionSource::query()->firstOrFail()->license)->toBe('personal-use');

    $again = $importer->preview($content);

    expect($again->duplicates)->toHaveCount(1)
        ->and($importer->import($again, 'My private pool', 'https://example.test/pool', 'personal-use', false))->toBe(0);
});
