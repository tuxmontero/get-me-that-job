<?php

namespace App\Services\Exams;

use App\Models\BankQuestion;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\ReviewCard;
use App\Models\User;
use Carbon\CarbonImmutable;

class SrsMemoryCalculator
{
    public function __construct(protected FsrsScheduler $scheduler) {}

    /** @param array<int, int> $topicIds */
    public function forTopics(User $user, array $topicIds): ?float
    {
        if ($topicIds === []) {
            return null;
        }

        $deckIds = Deck::query()
            ->where('user_id', $user->id)
            ->whereIn('exam_topic_id', $topicIds)
            ->pluck('id')
            ->all();

        $cards = ReviewCard::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($deckIds, $topicIds): void {
                $query->where(function ($inner) use ($deckIds): void {
                    $inner->where('reviewable_type', Flashcard::class)
                        ->whereIn('reviewable_id', Flashcard::query()->whereIn('deck_id', $deckIds)->select('id'));
                })->orWhere(function ($inner) use ($topicIds): void {
                    $inner->where('reviewable_type', BankQuestion::class)
                        ->whereIn('reviewable_id', BankQuestion::query()->whereHas('topics', fn ($q) => $q->whereIn('exam_topics.id', $topicIds))->select('id'));
                });
            })
            ->get();

        if ($cards->isEmpty()) {
            return null;
        }

        $sum = 0.0;
        $reviewed = 0;

        foreach ($cards as $card) {
            $state = new FsrsCardState(
                state: $card->state,
                stability: $card->stability,
                difficulty: $card->difficulty,
                lastReviewAt: $card->last_review_at !== null ? CarbonImmutable::parse($card->last_review_at) : null,
            );

            $sum += $this->scheduler->retrievability($state);
            if ($card->state === 'review') {
                $reviewed++;
            }
        }

        $coverage = $reviewed / $cards->count();

        return round(($sum / $cards->count()) * $coverage, 4);
    }
}
