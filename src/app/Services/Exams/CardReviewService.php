<?php

namespace App\Services\Exams;

use App\Enums\FlashcardType;
use App\Enums\ReviewRating;
use App\Models\Flashcard;
use App\Models\FsrsParameterSet;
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

        $result = $this->schedulerFor($card)->review($before, $rating, $at);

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
            'step_before' => $before->step,
            'reps_before' => $before->reps,
            'lapses_before' => $before->lapses,
            'due_at_before' => $before->dueAt,
            'last_review_at_before' => $before->lastReviewAt,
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

    protected function schedulerFor(ReviewCard $card): FsrsScheduler
    {
        $deckId = $card->reviewable instanceof Flashcard ? $card->reviewable->deck_id : null;

        $set = FsrsParameterSet::query()
            ->where('user_id', $card->user_id)
            ->where('active', true)
            ->where(function ($query) use ($deckId): void {
                $query->whereNull('deck_id');

                if ($deckId !== null) {
                    $query->orWhere('deck_id', $deckId);
                }
            })
            ->orderByRaw('deck_id is null')
            ->first();

        $parameters = $set?->parameters;

        if (! is_array($parameters) || count($parameters) !== 21) {
            return $this->scheduler;
        }

        return new FsrsScheduler(parameters: array_map('floatval', $parameters));
    }

    /**
     * Undo the most recent review for a card. Anki removes the revlog entry when
     * undoing, so the log row is deleted and the card is restored to its snapshot.
     */
    public function undo(ReviewCard $card): bool
    {
        $log = ReviewLog::query()
            ->where('review_card_id', $card->id)
            ->latest('reviewed_at')
            ->latest('id')
            ->first();

        if ($log === null) {
            return false;
        }

        $card->update([
            'state' => $log->state_before,
            'step' => $log->step_before,
            'stability' => $log->stability_before,
            'difficulty' => $log->difficulty_before,
            'due_at' => $log->due_at_before ?? now(),
            'last_review_at' => $log->last_review_at_before,
            'reps' => $log->reps_before,
            'lapses' => $log->lapses_before,
            'buried_until' => null,
        ]);

        $log->delete();

        return true;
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
    public function dueCards(User $user, ?int $targetId = null, ?int $deckId = null): Collection
    {
        $cards = ReviewCard::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('buried_until')->orWhere('buried_until', '<=', now()))
            ->where('due_at', '<=', now())
            ->whereNot(function ($query): void {
                $query->where('reviewable_type', Flashcard::class)
                    ->whereIn('reviewable_id', Flashcard::query()
                        ->where('type', FlashcardType::Cloze)
                        ->whereNotNull('parent_flashcard_id')
                        ->select('parent_flashcard_id'));
            })
            ->when($targetId !== null, function ($query) use ($targetId): void {
                $query->whereHas('reviewable', function ($morphQuery) use ($targetId): void {
                    if (method_exists($morphQuery->getModel(), 'targets')) {
                        $morphQuery->whereHas('topics.requirements.target', fn ($targetQuery) => $targetQuery->whereKey($targetId));
                    }
                });
            })
            ->when($deckId !== null, function ($query) use ($deckId): void {
                $query->where('reviewable_type', Flashcard::class)
                    ->whereIn('reviewable_id', Flashcard::query()->where('deck_id', $deckId)->select('id'));
            })
            ->with('reviewable')
            ->orderBy('due_at')
            ->get();

        $introduced = [];
        $reviews = [];

        return $cards->filter(function (ReviewCard $card) use (&$introduced, &$reviews): bool {
            $deck = $card->reviewable instanceof Flashcard ? $card->reviewable->deck : null;
            $settings = $deck?->effectiveSettings() ?? [];
            $key = (string) ($deck->id ?? 'bank');

            if ($card->state === 'new') {
                $cap = max(0, (int) ($settings['new_per_day'] ?? (int) config('gmtj.fsrs.new_per_day', 20)));
                $introduced[$key] = ($introduced[$key] ?? 0) + 1;

                return $introduced[$key] <= $cap;
            }

            $cap = max(0, (int) ($settings['reviews_per_day'] ?? (int) config('gmtj.fsrs.reviews_per_day', 200)));
            $reviews[$key] = ($reviews[$key] ?? 0) + 1;

            return $reviews[$key] <= $cap;
        })->values();
    }
}
