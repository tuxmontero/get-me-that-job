<?php

use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Services\Exams\AdaptiveSelector;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('raises difficulty after two good answers and lowers it after one bad answer', function (): void {
    $selector = app(AdaptiveSelector::class);

    expect($selector->nextDifficulty(2, [1.0, 1.0]))->toBe(3)
        ->and($selector->nextDifficulty(2, [1.0, 0.0]))->toBe(1)
        ->and($selector->nextDifficulty(2, [1.0]))->toBe(2)
        ->and($selector->nextDifficulty(4, [1.0, 1.0]))->toBe(4)
        ->and($selector->nextDifficulty(1, [0.0]))->toBe(1);
});

it('normalises numeric scores above one as percentages', function (): void {
    expect(app(AdaptiveSelector::class)->nextDifficulty(2, [80, 90]))->toBe(3);
});

it('selects the closest available difficulty and excludes seen questions', function (): void {
    $topic = ExamTopic::factory()->create();

    foreach ([1, 2, 3, 4] as $difficulty) {
        $question = BankQuestion::factory()->create([
            'type' => QuestionType::Open,
            'difficulty' => Difficulty::from($difficulty),
        ]);
        $question->topics()->attach($topic);
    }

    $selected = app(AdaptiveSelector::class)->selectQuestion(3, [], [$topic->id]);

    expect($selected)->not->toBeNull()
        ->and($selected?->difficulty)->toBe(Difficulty::Advanced);
});
