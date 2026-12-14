<?php

namespace App\Services\Verdicts\Criteria;

use App\Enums\CriterionResult;
use App\Models\Flashcard;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\SuccessCriterion;
use App\Models\User;
use App\Services\Exams\FsrsCardState;
use App\Services\Exams\FsrsScheduler;
use App\Services\Verdicts\CriterionEvaluation;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\ThresholdComparator;
use Carbon\CarbonImmutable;

class SrsEvaluator implements CriterionEvaluator
{
    public function __construct(protected ThresholdComparator $comparator) {}

    public function evaluate(SuccessCriterion $criterion, EvaluationContext $context): CriterionEvaluation
    {
        $query = $criterion->countQueryData() ?? [];
        $metric = (string) ($query['metric'] ?? 'due_today');
        $deckIds = is_array($query['deck_ids'] ?? null) ? array_map('intval', $query['deck_ids']) : [];
        $topicIds = is_array($query['topic_ids'] ?? null) ? array_map('intval', $query['topic_ids']) : [];

        $measured = match ($metric) {
            'due_today' => $this->dueToday($context->user),
            'review_count' => $this->reviewCount($context->user, $deckIds, $topicIds),
            'retention_7d' => $this->retention($context->user),
            'vocabulary_coverage' => $this->vocabularyCoverage($context->user, $deckIds),
            'retrievability_coverage' => $this->retrievabilityCoverage($context->user, $deckIds, $topicIds),
            default => null,
        };

        if ($measured === null) {
            return new CriterionEvaluation(CriterionResult::Fail, 0.0, __('verdicts.srs_no_data'));
        }

        $result = $this->comparator->compare(
            measured: $measured,
            target: $criterion->target_value,
            partial: $criterion->partial_value,
            comparison: $criterion->comparisonValue(),
        );

        return new CriterionEvaluation(
            result: $result,
            measuredValue: $measured,
            note: __('verdicts.srs_note', ['metric' => $metric, 'measured' => $measured]),
        );
    }

    protected function dueToday(User $user): int
    {
        return ReviewCard::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('buried_until')->orWhere('buried_until', '<=', now()))
            ->where('due_at', '<=', now())
            ->count();
    }

    /**
     * @param  array<int, int>  $deckIds
     * @param  array<int, int>  $topicIds
     */
    protected function reviewCount(User $user, array $deckIds, array $topicIds): int
    {
        return ReviewCard::query()
            ->where('user_id', $user->id)
            ->where('state', 'review')
            ->when($deckIds !== [], fn ($query) => $query->whereHasMorph('reviewable', [Flashcard::class], fn ($morph) => $morph->whereIn('deck_id', $deckIds)))
            ->when($topicIds !== [], fn ($query) => $query->whereHasMorph('reviewable', [Flashcard::class], fn ($morph) => $morph->whereHas('deck.topic', fn ($topic) => $topic->whereIn('exam_topics.id', $topicIds))))
            ->count();
    }

    protected function retention(User $user): ?float
    {
        $query = ReviewLog::query()
            ->whereHas('card', fn ($card) => $card->where('user_id', $user->id))
            ->where('reviewed_at', '>=', CarbonImmutable::now()->subDays(7));

        $total = $query->count();

        if ($total === 0) {
            return null;
        }

        $good = (clone $query)->where('rating', '>=', 3)->count();

        return round(($good / $total) * 100, 2);
    }

    /**
     * Share of the deck vocabulary whose current retrievability is at least 0.9.
     *
     * @param  array<int, int>  $deckIds
     * @param  array<int, int>  $topicIds
     */
    protected function retrievabilityCoverage(User $user, array $deckIds, array $topicIds): ?float
    {
        $cards = ReviewCard::query()
            ->where('user_id', $user->id)
            ->where('reviewable_type', Flashcard::class)
            ->when($deckIds !== [], fn ($query) => $query->whereIn('reviewable_id', Flashcard::query()->whereIn('deck_id', $deckIds)->select('id')))
            ->when($topicIds !== [], fn ($query) => $query->whereIn('reviewable_id', Flashcard::query()->whereHas('deck.topic', fn ($topic) => $topic->whereIn('exam_topics.id', $topicIds))->select('id')))
            ->get();

        if ($cards->isEmpty()) {
            return null;
        }

        $scheduler = app(FsrsScheduler::class);
        $strong = 0;

        foreach ($cards as $card) {
            if ($card->last_review_at === null || $card->stability === null) {
                continue;
            }

            $state = new FsrsCardState(
                state: $card->state,
                stability: $card->stability,
                lastReviewAt: CarbonImmutable::parse($card->last_review_at),
            );

            if ($scheduler->retrievability($state) >= 0.9) {
                $strong++;
            }
        }

        return round(($strong / $cards->count()) * 100, 2);
    }

    /** @param array<int, int> $deckIds */
    protected function vocabularyCoverage(User $user, array $deckIds): ?float
    {
        $cards = Flashcard::query()
            ->when($deckIds !== [], fn ($query) => $query->whereIn('deck_id', $deckIds))
            ->whereHas('deck', fn ($query) => $query->where('user_id', $user->id))
            ->count();

        if ($cards === 0) {
            return null;
        }

        $review = ReviewCard::query()
            ->where('user_id', $user->id)
            ->where('reviewable_type', Flashcard::class)
            ->where('state', 'review')
            ->when($deckIds !== [], fn ($query) => $query->whereIn('reviewable_id', Flashcard::query()->whereIn('deck_id', $deckIds)->select('id')))
            ->count();

        return round(($review / $cards) * 100, 2);
    }
}
