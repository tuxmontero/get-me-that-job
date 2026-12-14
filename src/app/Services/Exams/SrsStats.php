<?php

namespace App\Services\Exams;

use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\User;
use Carbon\CarbonImmutable;

class SrsStats
{
    public function __construct(protected FsrsScheduler $scheduler) {}

    /** @return array<string, mixed> */
    public function overview(User $user): array
    {
        $now = CarbonImmutable::now();
        $due = ReviewCard::query()->where('user_id', $user->id)->where('due_at', '<=', $now)->count();
        $reviewedToday = ReviewLog::query()->whereHas('card', fn ($query) => $query->where('user_id', $user->id))->whereDate('reviewed_at', $now->toDateString())->count();
        $reviews7 = ReviewLog::query()->whereHas('card', fn ($query) => $query->where('user_id', $user->id))->where('reviewed_at', '>=', $now->subDays(7));
        $reviewCount7 = (clone $reviews7)->count();
        $retention7 = $reviewCount7 > 0 ? round(((clone $reviews7)->where('rating', '>=', 3)->count() / $reviewCount7) * 100, 2) : null;

        $states = ReviewCard::query()
            ->where('user_id', $user->id)
            ->selectRaw('state, count(*) as aggregate')
            ->groupBy('state')
            ->pluck('aggregate', 'state')
            ->map(fn (mixed $value): int => (int) $value)
            ->all();

        $forecast = [];
        for ($day = 0; $day < 30; $day++) {
            $date = $now->startOfDay()->addDays($day);
            $forecast[$date->toDateString()] = ReviewCard::query()
                ->where('user_id', $user->id)
                ->whereBetween('due_at', [$date->startOfDay(), $date->endOfDay()])
                ->count();
        }

        $heatmap = [];
        for ($day = 59; $day >= 0; $day--) {
            $date = $now->startOfDay()->subDays($day);
            $heatmap[$date->toDateString()] = ReviewLog::query()
                ->whereHas('card', fn ($query) => $query->where('user_id', $user->id))
                ->whereDate('reviewed_at', $date->toDateString())
                ->count();
        }

        $cards = ReviewCard::query()->where('user_id', $user->id)->get();
        $retrievabilitySum = 0.0;
        $retrievabilityCount = 0;

        foreach ($cards as $card) {
            if ($card->last_review_at === null || $card->stability === null) {
                continue;
            }

            $retrievabilitySum += $this->scheduler->retrievability(new FsrsCardState(
                state: $card->state,
                stability: $card->stability,
                lastReviewAt: CarbonImmutable::parse($card->last_review_at),
            ));
            $retrievabilityCount++;
        }

        $timeToday = (int) ReviewLog::query()->whereHas('card', fn ($query) => $query->where('user_id', $user->id))->whereDate('reviewed_at', $now->toDateString())->sum('duration_ms');

        return [
            'due' => $due,
            'reviewed_today' => $reviewedToday,
            'retention_7d' => $retention7,
            'states' => $states,
            'forecast' => $forecast,
            'heatmap' => $heatmap,
            'average_retrievability' => $retrievabilityCount > 0 ? round($retrievabilitySum / $retrievabilityCount, 4) : null,
            'time_today_minutes' => round($timeToday / 60000, 1),
            'total_cards' => $cards->count(),
            'review_cards' => $cards->where('state', 'review')->count(),
        ];
    }
}
