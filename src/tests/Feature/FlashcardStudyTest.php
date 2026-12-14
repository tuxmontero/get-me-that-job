<?php

use App\Filament\Pages\Study;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\StudySession;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('studies a deck, persists reviews and undoes the last one', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id, 'settings' => ['new_per_day' => 20, 'reviews_per_day' => 200]]);
    Flashcard::factory()->count(3)->create(['deck_id' => $deck->id, 'back' => 'A definition']);
    $this->actingAs($user);

    $component = Livewire::test(Study::class)->call('startDeck', $deck->id);

    expect($component->get('cardId'))->not->toBeNull()
        ->and(ReviewCard::query()->where('user_id', $user->id)->count())->toBe(3);

    $cardId = $component->get('cardId');

    $component->call('reveal')->call('rate', 'good');

    expect(ReviewLog::query()->count())->toBe(1)
        ->and(StudySession::query()->where('user_id', $user->id)->count())->toBe(1);

    $log = ReviewLog::query()->firstOrFail();

    expect($log->rating)->toBe(3)
        ->and($log->state_before)->toBe('new');

    $component->call('undoLast');

    expect(ReviewLog::query()->count())->toBe(0)
        ->and($component->get('lastLogId'))->toBeNull();

    $restored = ReviewCard::query()->findOrFail($cardId);

    expect($restored->state)->toBe('new')
        ->and($restored->reps)->toBe(0);
});

it('respects the daily new-card limit per deck', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id, 'settings' => ['new_per_day' => 5, 'reviews_per_day' => 200]]);
    Flashcard::factory()->count(20)->create(['deck_id' => $deck->id]);

    foreach ($deck->cards as $card) {
        app(CardReviewService::class)->cardFor($user, $card);
    }

    expect(app(CardReviewService::class)->dueCards($user, deckId: $deck->id)->count())->toBe(5);
});

it('shows a summary and finishes the study session', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id]);
    Flashcard::factory()->create(['deck_id' => $deck->id]);
    $this->actingAs($user);

    $component = Livewire::test(Study::class)->call('startDeck', $deck->id);
    $component->call('reveal')->call('rate', 'easy');

    expect(StudySession::query()->first()?->correct_count)->toBe(1);

    $component->call('loadNext')->call('loadNext');

    expect($component->get('summary'))->not->toBeNull();
});
