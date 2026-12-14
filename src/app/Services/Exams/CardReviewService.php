<?php

namespace App\Services\Exams;

use App\Enums\ReviewRating;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class CardReviewService
{
    public function __construct(protected FsrsScheduler $scheduler) {}

    public function cardFor(User $user, Model $reviewable): ReviewCard
    {
        return ReviewCard::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'reviewable_type' => $reviewable->getMorphClass(),
                'reviewable_id' => $reviewable->getKey(),
            ],
            [
                'state' => 'new',
                'step' => 0,
                'reps' => 0,
                'lapses' => 0,
                'due_at' => now(),
            ],
        );
    }

    public function review(
        ReviewCard $card,
        ReviewRating $rating,
        CarbonInterface|string|null $reviewedAt = null,
        int $durationMs = 0,
        ?int $sessionId = null,
    ): ReviewCard {
        $at = CarbonImmutable::parse($reviewedAt ?? 'now', (string) config('app.timezone'));
        $before = new FsrsCardState(
            state: $card->state,
            step: $card->step,
            stability: $card->stability,
            difficulty: $card->difficulty,
            dueAt: $card->due_at !== null ? CarbonImmutable::parse($card->due_at) : null,
            lastReviewAt: $card->last_review_at !== null ? CarbonImmutable::parse($card->last_review_at) : null,
            reps: (int) $card->reps,
            lapses: (int) $card->lapses,
        );

        $result = $this->scheduler->review($before, $rating, $at);

        $card->update([
            'state' => $result->state,
            'step' => $result->step,
            'stability' => $result->stability,
            'difficulty' => $result->difficulty,
            'due_at' => $result->dueAt,
            'last_review_at' => $at,
            'reps' => $result->reps,
            'lapses' => $result->lapses,
            'buried_until' => null,
        ]);

        ReviewLog::query()->create([
            'review_card_id' => $card->id,
            'rating' => $this->ratingValue($rating),
            'state_before' => $result->stateBefore,
            'state_after' => $result->state,
            'stability_before' => $before->stability,
            'stability_after' => $result->stability,
            'difficulty_before' => $before->difficulty,
            'difficulty_after' => $result->difficulty,
            'elapsed_days' => $result->elapsedDays,
            'scheduled_days' => $result->intervalDays,
            'duration_ms' => max(0, $durationMs),
            'reviewed_at' => $at,
            'session_id' => $sessionId,
        ]);

        return $card->refresh();
    }

    public function ratingValue(ReviewRating $rating): int
    {
        return match ($rating) {
            ReviewRating::Again => 1,
            ReviewRating::Hard => 2,
            ReviewRating::Good => 3,
            ReviewRating::Easy => 4,
        };
    }

    /** @return Collection<int, ReviewCard> */
    public function dueCards(User $user, ?int $targetId = null): Collection
    {
        return ReviewCard::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('buried_until')->orWhere('buried_until', '<=', now()))
            ->where('due_at', '<=', now())
            ->when($targetId !== null, function ($query) use ($targetId): void {
                $query->whereHas('reviewable', function ($morphQuery) use ($targetId): void {
                    if (method_exists($morphQuery->getModel(), 'targets')) {
                        $morphQuery->whereHas('topics.requirements.target', fn ($targetQuery) => $targetQuery->whereKey($targetId));
                    }
                });
            })
            ->with('reviewable')
            ->orderBy('due_at')
            ->get();
    }
}
