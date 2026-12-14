<?php

use App\Models\BankQuestion;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\ExamTopic;
use App\Models\TopicMastery;
use App\Models\TopicMasterySnapshot;
use App\Models\User;
use App\Services\Exams\MasteryCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function answerForTopic(int $userId, ExamTopic $topic, array $attributes = [], ?string $finishedAt = null): ExamAnswer
{
    $session = ExamSession::factory()->create([
        'user_id' => $userId,
        'finished_at' => $finishedAt ?? now()->subMinute(),
    ]);

    $question = BankQuestion::factory()->create();
    $question->topics()->attach($topic);

    return ExamAnswer::factory()->create(array_merge([
        'exam_session_id' => $session->id,
        'bank_question_id' => $question->id,
        'difficulty_at_time' => 2,
        'ai_score' => 5,
    ], $attributes));
}

it('returns null when a topic has no finished answers', function (): void {
    $user = User::factory()->create();
    $topic = ExamTopic::factory()->create();

    expect(app(MasteryCalculator::class)->calculateForTopic($user, $topic))->toBeNull();
});

it('weights recency when calculating mastery', function (): void {
    $user = User::factory()->create();
    $topic = ExamTopic::factory()->create();

    answerForTopic($user->id, $topic, ['ai_score' => 5], now()->subMinute()->toDateTimeString());
    answerForTopic($user->id, $topic, ['ai_score' => 0], now()->subDays(90)->toDateTimeString());

    $result = app(MasteryCalculator::class)->calculateForTopic($user, $topic, now());

    expect($result)->not->toBeNull()
        ->and($result->score)->toBeGreaterThan(90)
        ->and($result->evidenceCount)->toBe(2)
        ->and($result->estimatedLevel)->toBe(4);
});

it('weights harder questions more', function (): void {
    $user = User::factory()->create();
    $topic = ExamTopic::factory()->create();

    answerForTopic($user->id, $topic, ['ai_score' => 5, 'difficulty_at_time' => 4]);
    answerForTopic($user->id, $topic, ['ai_score' => 0, 'difficulty_at_time' => 1]);

    $result = app(MasteryCalculator::class)->calculateForTopic($user, $topic, now());

    expect($result?->score)->toBeGreaterThan(75)->toBeLessThan(90);
});

it('recalculates and snapshots topic mastery', function (): void {
    $user = User::factory()->create();
    $topic = ExamTopic::factory()->create();
    answerForTopic($user->id, $topic, ['ai_score' => 4]);

    $count = app(MasteryCalculator::class)->recalculate($user, $topic);

    $mastery = TopicMastery::query()->where('user_id', $user->id)->where('exam_topic_id', $topic->id)->firstOrFail();

    expect($count)->toBe(1)
        ->and($mastery->score)->toBe(80.0)
        ->and($mastery->evidence_count)->toBe(1)
        ->and($mastery->confidence)->toBe(0.125)
        ->and(TopicMasterySnapshot::query()->count())->toBe(1);
});
