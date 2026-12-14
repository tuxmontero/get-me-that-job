<?php

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use App\Services\Exams\FlashcardExpander;
use Database\Seeders\FlashcardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds deck glossaries for each user', function (): void {
    $user = User::factory()->create();
    $this->seed(FlashcardSeeder::class);

    expect(Deck::query()->where('user_id', $user->id)->count())->toBe(8)
        ->and(Flashcard::query()->whereHas('deck', fn ($q) => $q->where('user_id', $user->id))->count())->toBeGreaterThanOrEqual(96)
        ->and(Deck::query()->where('user_id', $user->id)->first()?->cards()->count())->toBeGreaterThanOrEqual(12);
});

it('expands reversed and cloze cards', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id]);

    $reversed = Flashcard::factory()->create([
        'deck_id' => $deck->id,
        'type' => FlashcardType::BasicReversed,
        'front' => 'Question',
        'back' => 'Answer',
    ]);
    app(FlashcardExpander::class)->expand($reversed);

    expect($reversed->children()->count())->toBe(1)
        ->and($reversed->children()->first()?->front)->toBe('Answer');

    $cloze = Flashcard::factory()->create([
        'deck_id' => $deck->id,
        'type' => FlashcardType::Cloze,
        'front' => 'The {{c1::kernel}} manages {{c2::memory}}.',
        'back' => '',
    ]);
    app(FlashcardExpander::class)->expand($cloze);

    expect($cloze->children()->count())->toBe(2)
        ->and($cloze->children()->pluck('back')->all())->toContain('kernel', 'memory');
});
