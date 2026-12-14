<?php

use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\User;
use App\Services\Exams\SrsStats;
use Database\Seeders\SrsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports heatmap, forecast, retention and states from simulated reviews', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id]);
    Flashcard::factory()->count(8)->create(['deck_id' => $deck->id]);

    $this->seed(SrsDemoSeeder::class);

    $stats = app(SrsStats::class)->overview($user);

    expect($stats['heatmap'])->toHaveCount(60)
        ->and($stats['forecast'])->toHaveCount(30)
        ->and(array_sum($stats['heatmap']))->toBeGreaterThan(0)
        ->and($stats['total_cards'])->toBe(8)
        ->and($stats['states'])->not->toBeEmpty()
        ->and(ReviewLog::query()->count())->toBeGreaterThan(0)
        ->and(ReviewCard::query()->where('user_id', $user->id)->count())->toBe(8);
});
