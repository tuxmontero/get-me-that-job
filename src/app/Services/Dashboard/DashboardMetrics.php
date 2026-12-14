<?php

namespace App\Services\Dashboard;

use App\Enums\PhaseGateStatus;
use App\Enums\RequirementStatus;
use App\Enums\RequirementType;
use App\Enums\Verdict;
use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\Application;
use App\Models\DailyLog;
use App\Models\MockInterview;
use App\Models\PeriodVerdict;
use App\Models\PhaseGate;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\ProfileSuggestion;
use App\Models\Requirement;
use App\Models\ResearchFinding;
use App\Models\ReviewCard;
use App\Models\ReviewLog;
use App\Models\Target;
use App\Models\TopicMastery;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\Domain\ReadinessIndex;
use App\Services\Domain\ReadinessReport;
use Carbon\CarbonImmutable;

class DashboardMetrics
{
    public function __construct(protected ReadinessIndex $readiness) {}

    /** @return array<string, mixed> */
    public function forTarget(Target $target): array
    {
        $target->loadMissing([
            'requirements.skill',
            'requirements.gap',
            'requirements.stories',
            'requirements.portfolioProjects',
            'requirements.examTopics',
            'researchReports.findings',
        ]);

        $now = CarbonImmutable::now();
        $plan = $target->prepPlans()->latest('version')->first();
        $report = $this->readiness->calculate($target);
        $indicators = [
            $this->timeProgress($target, $plan, $now),
            $this->mustHaves($target),
            $this->gapsClosed($target),
            $this->planVsReal($target, $now),
            $this->hours($target, $now),
            $this->researchReviewed($target),
            $this->narrative($report),
            $this->mocks($target),
            $this->topicMastery($target, $report),
            $this->srs($target->user_id, $now),
            $this->exams($target, $now),
            $this->consistency($target, $plan, $now),
            $this->globalReadiness($target, $report),
        ];

        return [
            'target' => [
                'id' => $target->id,
                'company' => $target->company_name,
                'role' => $target->role_title,
                'status' => $target->status->value,
                'status_label' => $target->status->getLabel(),
                'ready_date' => $target->target_ready_date?->toDateString(),
            ],
            'verdicts' => $this->verdicts($target, $now),
            'readiness' => $report->toArray(),
            'indicators' => $indicators,
            'ai' => $this->aiSpend($target->user, $now),
            'pending' => $this->pendingQuestionnaires($target),
            'targets' => $this->comparison($target->user, $target),
            'topics' => $this->topicHeatmap($target),
        ];
    }

    /** @return array<string, mixed> */
    protected function timeProgress(Target $target, ?PrepPlan $plan, CarbonImmutable $now): array
    {
        $start = $plan?->start_date !== null ? CarbonImmutable::parse($plan->start_date) : CarbonImmutable::parse($target->created_at ?? $now);
        $end = $target->target_ready_date !== null ? CarbonImmutable::parse($target->target_ready_date) : null;
        $total = $end !== null ? max(1, (int) $start->startOfDay()->diffInDays($end->startOfDay())) : 0;
        $elapsed = $end !== null ? max(0, (int) $start->startOfDay()->diffInDays($now->startOfDay())) : 0;
        $percent = $total > 0 ? $this->percent($elapsed, $total) : 0.0;

        return $this->indicator('time_progress', $percent, $total, __('dashboard.indicators.time_progress'), [
            'elapsed' => $elapsed,
            'total' => $total,
            'ready_date' => $end?->toDateString(),
        ]);
    }

    /** @return array<string, mixed> */
    protected function mustHaves(Target $target): array
    {
        $requirements = $target->requirements
            ->where('status', RequirementStatus::Accepted)
            ->where('type', RequirementType::MustHave);
        $skills = $target->user->userSkills()->get()->keyBy('skill_id');
        $covered = $requirements->filter(function (Requirement $requirement) use ($skills): bool {
            $skill = $skills->get($requirement->skill_id);
            $current = $requirement->current_level !== null
                ? (int) $requirement->current_level
                : ($skill instanceof UserSkill ? (int) $skill->level : 0);

            return $current >= (int) $requirement->target_level;
        })->count();

        return $this->indicator('must_haves', $this->percent($covered, $requirements->count()), $covered, __('dashboard.indicators.must_haves'), [
            'total' => $requirements->count(),
            'covered' => $covered,
        ]);
    }

    /** @return array<string, mixed> */
    protected function gapsClosed(Target $target): array
    {
        $requirements = $target->requirements->filter(fn (Requirement $requirement): bool => $requirement->gap !== null);
        $weightTotal = $requirements->sum(fn (Requirement $requirement): float => max(0.01, (float) $requirement->weight));
        $weightClosed = $requirements->filter(function (Requirement $requirement): bool {
            $gap = $requirement->gap;

            return $gap !== null && ((float) $gap->gap_score <= 0.0001 || (int) $gap->current_level >= (int) $gap->target_level);
        })->sum(fn (Requirement $requirement): float => max(0.01, (float) $requirement->weight));

        return $this->indicator('gaps_closed', $this->percent($weightClosed, $weightTotal), $requirements->count(), __('dashboard.indicators.gaps_closed'), [
            'initial' => $requirements->count(),
        ]);
    }

    /** @return array<string, mixed> */
    protected function planVsReal(Target $target, CarbonImmutable $now): array
    {
        $tasks = PrepTask::query()->where('target_id', $target->id)->get();
        $due = $tasks->filter(fn (PrepTask $task): bool => $task->due_date !== null && $task->due_date->lte($now));
        $done = $due->filter(fn (PrepTask $task): bool => $task->status->value === 'done')->count();

        return $this->indicator('plan_vs_real', $this->percent($done, $due->count()), $done, __('dashboard.indicators.plan_vs_real'), [
            'due' => $due->count(),
            'done' => $done,
            'total' => $tasks->count(),
        ]);
    }

    /** @return array<string, mixed> */
    protected function hours(Target $target, CarbonImmutable $now): array
    {
        $tasks = PrepTask::query()->where('target_id', $target->id)->get();
        $weekStart = $now->startOfWeek();
        $weekEnd = $now->endOfWeek();
        $weekTasks = $tasks->filter(fn (PrepTask $task): bool => $task->due_date !== null && $task->due_date->between($weekStart, $weekEnd));
        $weekPercent = $this->percent((float) $weekTasks->sum('actual_hours'), (float) $weekTasks->sum('estimated_hours'));
        $totalPercent = $this->percent((float) $tasks->sum('actual_hours'), (float) $tasks->sum('estimated_hours'));

        return $this->indicator('hours', $weekPercent, (float) $weekTasks->sum('actual_hours'), __('dashboard.indicators.hours'), [
            'week_estimated' => round((float) $weekTasks->sum('estimated_hours'), 1),
            'week_actual' => round((float) $weekTasks->sum('actual_hours'), 1),
            'total_percent' => $totalPercent,
        ]);
    }

    /** @return array<string, mixed> */
    protected function researchReviewed(Target $target): array
    {
        $findings = ResearchFinding::query()
            ->whereHas('report', fn ($query) => $query->where('target_id', $target->id))
            ->get();
        $reviewed = $findings->filter(fn (ResearchFinding $finding): bool => $finding->user_verdict !== null)->count();

        return $this->indicator('research_reviewed', $this->percent($reviewed, $findings->count()), $reviewed, __('dashboard.indicators.research_reviewed'), [
            'total' => $findings->count(),
            'reviewed' => $reviewed,
        ]);
    }

    /** @return array<string, mixed> */
    protected function narrative(ReadinessReport $report): array
    {
        return $this->indicator('narrative', $report->narrativeCoverage, $report->coveredMandatoryCount, __('dashboard.indicators.narrative'), [
            'formula' => 'mandatory requirements with story or project / mandatory requirements',
        ]);
    }

    /** @return array<string, mixed> */
    protected function mocks(Target $target): array
    {
        /** @var array<int, float> $scores */
        $scores = [];

        foreach (MockInterview::query()->where('target_id', $target->id)->whereNotNull('scorecard')->latest('held_at')->limit(5)->get() as $mock) {
            $scorecard = is_array($mock->scorecard) ? $mock->scorecard : [];
            $value = $scorecard['overall'] ?? $scorecard['score'] ?? $scorecard['average'] ?? null;

            if (is_numeric($value)) {
                $scores[] = (float) $value;
            }
        }

        $scores = collect($scores);

        $average = $scores->isEmpty() ? 0.0 : round((float) $scores->avg(), 2);
        $trend = $scores->count() >= 2 ? round((float) $scores->first() - (float) $scores->slice(1)->avg(), 2) : 0.0;

        return $this->indicator('mocks', $this->percent($average, 5), $average, __('dashboard.indicators.mocks'), [
            'count' => $scores->count(),
            'trend' => $trend,
        ]);
    }

    /** @return array<string, mixed> */
    protected function topicMastery(Target $target, ReadinessReport $report): array
    {
        $topicIds = $target->requirements
            ->flatMap(fn (Requirement $requirement) => $requirement->examTopics->pluck('id'))
            ->unique()
            ->values();
        $scores = TopicMastery::query()
            ->where('user_id', $target->user_id)
            ->whereIn('exam_topic_id', $topicIds)
            ->pluck('score');
        $average = $scores->isEmpty() ? 0.0 : round((float) $scores->avg(), 1);

        return $this->indicator('topic_mastery', $average, (float) $average, __('dashboard.indicators.topic_mastery'), [
            'topics' => $topicIds->count(),
            'evaluated' => $scores->count(),
            'readiness' => $report->index,
        ]);
    }

    /** @return array<string, mixed> */
    protected function srs(int $userId, CarbonImmutable $now): array
    {
        $due = ReviewCard::query()->where('user_id', $userId)->where('due_at', '<=', $now)->count();
        $reviewed = ReviewLog::query()
            ->whereHas('card', fn ($query) => $query->where('user_id', $userId))
            ->whereDate('reviewed_at', $now->toDateString())
            ->count();
        $percent = ($due + $reviewed) > 0 ? $this->percent($reviewed, $due + $reviewed) : 100.0;

        return $this->indicator('srs', $percent, $due, __('dashboard.indicators.srs'), [
            'due' => $due,
            'reviewed_today' => $reviewed,
        ]);
    }

    /** @return array<string, mixed> */
    protected function exams(Target $target, CarbonImmutable $now): array
    {
        $sessions = $target->user->examSessions()
            ->where('finished_at', '>=', $now->startOfWeek())
            ->orderByDesc('finished_at')
            ->limit(5)
            ->get();
        $scores = $sessions->pluck('score')->filter(fn (mixed $score): bool => is_numeric($score))->map(fn (mixed $score): float => (float) $score);
        $average = $scores->isEmpty() ? 0.0 : round((float) $scores->avg(), 1);
        $trend = $scores->count() >= 2 ? round((float) $scores->first() - (float) $scores->slice(1)->avg(), 1) : 0.0;

        return $this->indicator('exams', $average, $sessions->count(), __('dashboard.indicators.exams'), [
            'week_count' => $sessions->count(),
            'trend' => $trend,
        ]);
    }

    /** @return array<string, mixed> */
    protected function consistency(Target $target, ?PrepPlan $plan, CarbonImmutable $now): array
    {
        $studyDays = DailyLog::query()->where('user_id', $target->user_id)->distinct('log_date')->count('log_date');
        $metDays = PeriodVerdict::query()
            ->where('user_id', $target->user_id)
            ->where('target_id', $target->id)
            ->where('period_type', 'day')
            ->where('verdict', Verdict::Pass->value)
            ->count();
        $weeks = PeriodVerdict::query()
            ->where('user_id', $target->user_id)
            ->where('target_id', $target->id)
            ->where('period_type', 'week')
            ->count();
        $metWeeks = PeriodVerdict::query()
            ->where('user_id', $target->user_id)
            ->where('target_id', $target->id)
            ->where('period_type', 'week')
            ->where('verdict', Verdict::Pass->value)
            ->count();

        return $this->indicator('consistency', $this->percent($metDays, $studyDays), $metDays, __('dashboard.indicators.consistency'), [
            'study_days' => $studyDays,
            'weeks' => $weeks,
            'met_weeks' => $metWeeks,
            'plan_start' => $plan?->start_date !== null ? CarbonImmutable::parse($plan->start_date)->toDateString() : null,
        ]);
    }

    /** @return array<string, mixed> */
    protected function globalReadiness(Target $target, ReadinessReport $report): array
    {
        return $this->indicator('global_readiness', round($report->index, 1), round($report->index, 1), __('dashboard.indicators.global_readiness'), [
            'formula' => $report->formula,
        ]);
    }

    /** @return array<string, mixed> */
    protected function verdicts(Target $target, CarbonImmutable $now): array
    {
        $yesterday = PeriodVerdict::query()
            ->where('target_id', $target->id)
            ->where('period_type', 'day')
            ->where('period_key', $now->subDay()->toDateString())
            ->first();
        $week = PeriodVerdict::query()
            ->where('target_id', $target->id)
            ->where('period_type', 'week')
            ->latest('period_key')
            ->first();
        $gate = PhaseGate::query()
            ->whereHas('phase', fn ($query) => $query->whereHas('plan', fn ($plan) => $plan->where('target_id', $target->id)))
            ->where('status', PhaseGateStatus::Open->value)
            ->with('phase')
            ->first();
        $streak = 0;

        for ($day = $now->startOfDay(); $day->gte($now->subDays(60)); $day = $day->subDay()) {
            $passed = PeriodVerdict::query()
                ->where('target_id', $target->id)
                ->where('period_type', 'day')
                ->where('period_key', $day->toDateString())
                ->where('verdict', Verdict::Pass->value)
                ->exists();

            if (! $passed) {
                break;
            }

            $streak++;
        }

        return [
            'yesterday' => [
                'verdict' => $yesterday?->verdict->getLabel(),
                'score' => $yesterday !== null ? round((float) $yesterday->score, 1) : null,
            ],
            'week' => [
                'verdict' => $week?->verdict->getLabel(),
                'score' => $week !== null ? round((float) $week->score, 1) : null,
            ],
            'gate' => [
                'name' => $gate?->phase?->name,
                'status' => $gate?->status->getLabel(),
            ],
            'streak' => $streak,
        ];
    }

    /** @return array<string, mixed> */
    protected function aiSpend(User $user, CarbonImmutable $now): array
    {
        $spent = (float) AiRun::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $now->startOfMonth())
            ->sum('cost_usd');
        $budget = (float) (AiSetting::query()->where('user_id', $user->id)->value('monthly_budget_usd') ?? config('gmtj.ai.monthly_budget_usd', 10));

        return [
            'spent' => round($spent, 2),
            'budget' => round($budget, 2),
            'percent' => $this->percent($spent, $budget),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function pendingQuestionnaires(Target $target): array
    {
        $requirements = $target->requirements
            ->filter(fn (Requirement $requirement): bool => $requirement->status === RequirementStatus::Proposed || $requirement->current_level === null)
            ->take(5)
            ->map(fn (Requirement $requirement): array => [
                'kind' => 'requirement',
                'label' => $requirement->description,
            ])
            ->values();
        $suggestions = ProfileSuggestion::query()
            ->where('user_id', $target->user_id)
            ->whereNull('reviewed_at')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn (ProfileSuggestion $suggestion): array => [
                'kind' => 'suggestion',
                'label' => (string) data_get($suggestion->payload, 'text', $suggestion->kind),
            ])
            ->values();

        return $requirements->concat($suggestions)->all();
    }

    /** @return array<int, array<string, mixed>> */
    protected function comparison(User $user, Target $current): array
    {
        return Target::query()
            ->where('user_id', $user->id)
            ->orderByDesc('priority')
            ->get()
            ->map(function (Target $target) use ($current): array {
                return [
                    'id' => $target->id,
                    'current' => $target->id === $current->id,
                    'company' => $target->company_name,
                    'role' => $target->role_title,
                    'status' => $target->status->getLabel(),
                    'readiness' => round((float) ($target->readiness_index ?? 0), 1),
                    'ready_date' => $target->target_ready_date?->toDateString(),
                    'active_applications' => Application::query()
                        ->where('target_id', $target->id)
                        ->whereIn('status', ['applied', 'screening', 'interviewing', 'offer'])
                        ->count(),
                ];
            })
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    protected function topicHeatmap(Target $target): array
    {
        $mastery = TopicMastery::query()
            ->where('user_id', $target->user_id)
            ->get()
            ->keyBy('exam_topic_id');
        $rows = [];

        foreach ($target->requirements as $requirement) {
            foreach ($requirement->examTopics as $topic) {
                $row = $mastery->get($topic->id);
                $score = $row instanceof TopicMastery ? (float) $row->score : 0.0;

                $rows[] = [
                    'topic' => is_array($topic->name) ? (string) ($topic->name['es'] ?? $topic->name['en'] ?? $topic->slug) : (string) $topic->name,
                    'level' => (int) $requirement->target_level,
                    'score' => round($score, 1),
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array<string, mixed>
     */
    protected function indicator(string $key, float $percent, mixed $value, string $label, array $detail = []): array
    {
        $percent = max(0.0, min(100.0, round($percent, 1)));

        return [
            'key' => $key,
            'label' => $label,
            'percent' => $percent,
            'value' => $value,
            'detail' => $detail,
        ];
    }

    protected function percent(float|int $numerator, float|int $denominator): float
    {
        return $denominator > 0 ? round(($numerator / $denominator) * 100, 1) : 0.0;
    }
}
