<?php

use App\Enums\ReviewRating;
use App\Models\BankQuestion;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a card and writes an immutable FSRS review log', function (): void {
    $user = User::factory()->create();
    $question = BankQuestion::factory()->create(['prompt' => 'What is an inode?']);
    $service = app(CardReviewService::class);

    $card = $service->cardFor($user, $question);
    $reviewed = $service->review($card, ReviewRating::Good, '2026-01-01 09:00:00', 1200);

    expect($reviewed->state)->toBe('learning')
        ->and($reviewed->reps)->toBe(1)
        ->and($reviewed->last_review_at?->toDateTimeString())->toBe('2026-01-01 09:00:00')
        ->and(ReviewLog::query()->count())->toBe(1);

    $log = ReviewLog::query()->firstOrFail();

    expect($log->rating)->toBe(3)
        ->and($log->state_before)->toBe('new')
        ->and($log->state_after)->toBe('learning')
        ->and($log->duration_ms)->toBe(1200)
        ->and($log->stability_after)->toBe(2.3065);
});

it('returns only due cards for the user', function (): void {
    $user = User::factory()->create();
    $due = ReviewCard::factory()->create(['user_id' => $user->id, 'due_at' => now()->subHour()]);
    ReviewCard::factory()->create(['user_id' => $user->id, 'due_at' => now()->addDay()]);

    expect(app(CardReviewService::class)->dueCards($user)->pluck('id')->all())->toBe([$due->id]);
});
