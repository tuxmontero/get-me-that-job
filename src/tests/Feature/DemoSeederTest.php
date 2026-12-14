<?php

use App\Models\BankQuestion;
use App\Models\CandidateProfile;
use App\Models\DailyCommitment;
use App\Models\ExamSession;
use App\Models\Gap;
use App\Models\PeriodVerdict;
use App\Models\PortfolioProject;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\Story;
use App\Models\Target;
use App\Models\TopicMastery;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds a complete demo scenario', function (): void {
    $this->seed(DemoSeeder::class);

    $target = Target::query()->firstOrFail();

    expect(CandidateProfile::query()->count())->toBe(1)
        ->and(Target::query()->count())->toBe(1)
        ->and(Requirement::query()->count())->toBe(16)
        ->and(Gap::query()->where('gap_score', '>', 0)->count())->toBeGreaterThan(10)
        ->and(PrepPlan::query()->count())->toBe(1)
        ->and(PrepTask::query()->count())->toBe(12)
        ->and(DailyCommitment::query()->count())->toBe(5)
        ->and(PeriodVerdict::query()->count())->toBe(2)
        ->and(Story::query()->count())->toBe(2)
        ->and(PortfolioProject::query()->count())->toBe(1)
        ->and(ExamSession::query()->count())->toBe(1)
        ->and(BankQuestion::query()->count())->toBe(3)
        ->and(TopicMastery::query()->count())->toBeGreaterThan(0)
        ->and($target->readiness_index)->toBeGreaterThan(0);
});

it('is idempotent when run twice', function (): void {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Target::query()->count())->toBe(1)
        ->and(Requirement::query()->count())->toBe(16)
        ->and(PrepPlan::query()->count())->toBe(1)
        ->and(Story::query()->count())->toBe(2);
});
