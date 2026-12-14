<?php

use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Models\QuestionSource;
use App\Services\Exams\ExamTaxonomySynchronizer;
use App\Services\Skills\TaxonomySynchronizer;
use Database\Seeders\ExternalQuestionSeeder;
use Database\Seeders\OriginalQuestionSeeder;
use Database\Seeders\QuestionSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds a bilingual original bank with sources, topics and objective questions', function (): void {
    app(TaxonomySynchronizer::class)->sync();
    app(ExamTaxonomySynchronizer::class)->sync();
    $this->seed(QuestionSourceSeeder::class);
    $this->seed(OriginalQuestionSeeder::class);
    $this->seed(ExternalQuestionSeeder::class);

    $source = QuestionSource::query()->where('slug', 'original')->firstOrFail();

    expect(BankQuestion::query()->count())->toBeGreaterThan(40)
        ->and(BankQuestion::query()->where('language', 'es')->count())->toBeGreaterThan(20)
        ->and(BankQuestion::query()->where('language', 'en')->count())->toBeGreaterThan(20)
        ->and(BankQuestion::query()->where('type', 'multiple_choice')->count())->toBeGreaterThan(0)
        ->and(BankQuestion::query()->where('type', 'command')->count())->toBeGreaterThan(0)
        ->and(ExamTopic::query()->count())->toBeGreaterThan(20)
        ->and($source->license)->toBe('CC BY 4.0')
        ->and($source->redistributable)->toBeTrue()
        ->and(QuestionSource::query()->where('slug', 'chassing-linux-sysadmin-interview-questions')->exists())->toBeTrue()
        ->and(BankQuestion::query()->whereHas('source', fn ($query) => $query->where('slug', 'chassing-linux-sysadmin-interview-questions'))->count())->toBeGreaterThan(50);
});
