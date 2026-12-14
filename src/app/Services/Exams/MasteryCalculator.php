<?php

namespace App\Services\Exams;

use App\Models\ExamAnswer;
use App\Models\ExamTopic;
use App\Models\TopicMastery;
use App\Models\TopicMasterySnapshot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class MasteryCalculator
{
    public function calculateForTopic(User $user, ExamTopic $topic, CarbonInterface|string|null $now = null): ?TopicMasteryResult
    {
        $timezone = (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::parse($now ?? 'now', $timezone);
        $halfLife = max(1.0, (float) config('gmtj.exam.mastery_half_life_days', 30));

        $answers = ExamAnswer::query()
            ->whereHas('session', fn ($query) => $query->where('user_id', $user->id)->whereNotNull('finished_at'))
            ->whereHas('question.topics', fn ($query) => $query->where('exam_topics.id', $topic->id))
            ->with('session')
            ->get();

        $scores = $answers
            ->map(fn (ExamAnswer $answer): ?float => $this->scoreOf($answer))
            ->filter(fn (?float $score): bool => $score !== null);

        if ($scores->isEmpty()) {
            return null;
        }

        $weightedTotal = 0.0;
        $weightSum = 0.0;

        foreach ($answers as $index => $answer) {
            $score = $this->scoreOf($answer);

            if ($score === null) {
                continue;
            }

            $finished = $answer->session?->finished_at;
            $daysOld = $finished !== null ? max(0.0, (float) $finished->diffInDays($now)) : 0.0;
            $recency = exp(-$daysOld / $halfLife);
            $difficulty = max(1, (int) $answer->difficulty_at_time);
            $weight = $difficulty * max(0.05, $recency);

            $weightedTotal += $score * $weight;
            $weightSum += $weight;
        }

        if ($weightSum <= 0) {
            return null;
        }

        $score = max(0.0, min(100.0, ($weightedTotal / $weightSum) * 100));
        $thresholds = config('gmtj.exam.mastery_levels', []);
        $level = 1;

        if ($score >= (float) ($thresholds['expert'] ?? 90)) {
            $level = 4;
        } elseif ($score >= (float) ($thresholds['advanced'] ?? 75)) {
            $level = 3;
        } elseif ($score >= (float) ($thresholds['intermediate'] ?? 55)) {
            $level = 2;
        }

        $target = max(1, (int) config('gmtj.exam.confidence_evidence_target', 8));
        $confidence = min(1.0, $scores->count() / $target);

        return new TopicMasteryResult(
            topicId: (int) $topic->getKey(),
            score: $score,
            estimatedLevel: $level,
            confidence: $confidence,
            evidenceCount: $scores->count(),
        );
    }

    public function recalculate(User $user, ?ExamTopic $topic = null): int
    {
        $topics = $topic !== null
            ? collect([$topic])
            : ExamTopic::query()
                ->whereHas('questions.answers.session', fn ($query) => $query->where('user_id', $user->id)->whereNotNull('finished_at'))
                ->get();

        $count = 0;

        DB::transaction(function () use ($user, $topics, &$count): void {
            foreach ($topics as $topic) {
                $result = $this->calculateForTopic($user, $topic);

                if ($result === null) {
                    continue;
                }

                TopicMastery::query()->updateOrCreate(
                    ['user_id' => $user->id, 'exam_topic_id' => $topic->id],
                    [
                        'score' => $result->score,
                        'estimated_level' => $result->estimatedLevel,
                        'confidence' => $result->confidence,
                        'evidence_count' => $result->evidenceCount,
                        'updated_at' => now(),
                    ],
                );

                TopicMasterySnapshot::query()->create([
                    'user_id' => $user->id,
                    'exam_topic_id' => $topic->id,
                    'score' => $result->score,
                    'estimated_level' => $result->estimatedLevel,
                    'captured_at' => now(),
                ]);

                $count++;
            }
        });

        return $count;
    }

    protected function scoreOf(ExamAnswer $answer): ?float
    {
        if ($answer->ai_score !== null) {
            return max(0.0, min(1.0, (float) $answer->ai_score / 5));
        }

        if ($answer->is_correct !== null) {
            return $answer->is_correct ? 1.0 : 0.0;
        }

        if ($answer->self_grade !== null) {
            $scores = config('gmtj.exam.self_grade_scores', []);
            $key = $answer->self_grade->value;

            return (float) ($scores[$key] ?? 0);
        }

        return null;
    }
}
