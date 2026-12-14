<?php

namespace App\Services\Exams;

use App\Enums\QuestionStatus;
use App\Models\BankQuestion;
use Illuminate\Support\Collection;

class AdaptiveSelector
{
    /**
     * @param  array<int, float|bool|int|null>  $recentScores
     */
    public function nextDifficulty(int $current, array $recentScores): int
    {
        $current = max(1, min(4, $current));
        $scores = array_values($recentScores);

        if ($scores === []) {
            return $current;
        }

        $threshold = (float) config('gmtj.exam.adaptive.good_threshold', 0.6);
        $streakTarget = (int) config('gmtj.exam.adaptive.good_streak_to_increase', 2);

        $last = $this->scoreOf(end($scores));

        if ($last !== null && $last < $threshold) {
            return max(1, $current - 1);
        }

        $streak = 0;

        for ($index = count($scores) - 1; $index >= 0; $index--) {
            $score = $this->scoreOf($scores[$index]);

            if ($score === null || $score < $threshold) {
                break;
            }

            $streak++;
        }

        if ($streak >= $streakTarget) {
            return min(4, $current + 1);
        }

        return $current;
    }

    /**
     * @param  array<int, int>  $excludeIds
     * @param  array<int, int>  $topicIds
     */
    public function selectQuestion(int $difficulty, array $excludeIds = [], array $topicIds = []): ?BankQuestion
    {
        $difficulty = max(1, min(4, $difficulty));

        /** @var Collection<int, BankQuestion> $questions */
        $questions = BankQuestion::query()
            ->where('status', QuestionStatus::Active->value)
            ->when($excludeIds !== [], fn ($query) => $query->whereNotIn('id', $excludeIds))
            ->when($topicIds !== [], fn ($query) => $query->whereHas('topics', fn ($topicQuery) => $topicQuery->whereIn('exam_topics.id', $topicIds)))
            ->get();

        if ($questions->isEmpty()) {
            return null;
        }

        $byDifficulty = $questions->groupBy(fn (BankQuestion $question): int => (int) $question->difficulty->value);

        $ordered = $byDifficulty->keys()->sortBy(fn (int $value): int => abs($value - $difficulty))->values();

        /** @var BankQuestion $selected */
        $selected = $byDifficulty->get($ordered->first())->shuffle()->first();

        return $selected;
    }

    protected function scoreOf(mixed $value): ?float
    {
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        if (is_numeric($value)) {
            $score = (float) $value;

            return $score > 1 ? min(1.0, $score / 100) : max(0.0, $score);
        }

        return null;
    }
}
