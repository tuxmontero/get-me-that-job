<?php

use App\Enums\ReviewRating;
use App\Models\BankQuestion;
use App\Models\FsrsParameterSet;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use App\Services\Exams\SrsOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports review logs and imports optimized parameters with activation', function (): void {
    $user = User::factory()->create();
    $question = BankQuestion::factory()->create();
    $card = app(CardReviewService::class)->cardFor($user, $question);
    app(CardReviewService::class)->review($card, ReviewRating::Good);
    app(CardReviewService::class)->review($card->refresh(), ReviewRating::Hard);

    $dir = sys_get_temp_dir().'/gmtj-srs-'.bin2hex(random_bytes(4));
    mkdir($dir, 0755, true);
    $csv = $dir.'/review_logs.csv';

    expect(app(SrsOptimizer::class)->exportLogs($user, $csv))->toBe(2);

    $rows = array_map('str_getcsv', file($csv, FILE_IGNORE_NEW_LINES) ?: []);

    expect($rows[0])->toBe(['card_id', 'rating', 'reviewed_at', 'state_before', 'state_after', 'elapsed_days', 'scheduled_days', 'duration_ms'])
        ->and($rows)->toHaveCount(3);

    $parameters = array_fill(0, 21, 0.5);
    file_put_contents($dir.'/parameters.json', json_encode([
        'parameters' => $parameters,
        'log_loss_after' => 0.31,
        'reviews_used' => 2,
    ], JSON_THROW_ON_ERROR));

    $set = app(SrsOptimizer::class)->import($user, path: $dir.'/parameters.json');

    expect($set)->not->toBeNull()
        ->and($set?->active)->toBeTrue()
        ->and($set?->parameters)->toHaveCount(21)
        ->and($set?->reviews_used)->toBe(2)
        ->and(FsrsParameterSet::query()->where('active', true)->count())->toBe(1);

    $older = FsrsParameterSet::query()->create([
        'user_id' => $user->id,
        'parameters' => array_fill(0, 21, 0.4),
        'source' => 'optimized',
        'reviews_used' => 2000,
        'active' => false,
    ]);

    app(SrsOptimizer::class)->activate($older);

    expect($older->refresh()->active)->toBeTrue()
        ->and($set?->refresh()->active)->toBeFalse()
        ->and(FsrsParameterSet::query()->where('active', true)->count())->toBe(1);
});

it('rejects parameter sets that do not contain 21 values', function (): void {
    $user = User::factory()->create();
    $dir = sys_get_temp_dir().'/gmtj-srs-bad-'.bin2hex(random_bytes(4));
    mkdir($dir, 0755, true);
    file_put_contents($dir.'/parameters.json', json_encode(['parameters' => [1, 2, 3]], JSON_THROW_ON_ERROR));

    app(SrsOptimizer::class)->import($user, path: $dir.'/parameters.json');
})->throws(RuntimeException::class);
