<?php

namespace App\Services\Reports;

use App\Models\Application;
use App\Models\PeriodVerdict;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\Target;
use App\Models\WeeklyReview;

class ReportGenerator
{
    public const TYPES = ['company', 'gaps', 'plan', 'weekly', 'retrospective'];

    /** @return array{title: string, markdown: string} */
    public function generate(Target $target, string $type, string $locale = 'es'): array
    {
        $type = in_array($type, self::TYPES, true) ? $type : 'company';
        $markdown = match ($type) {
            'company' => $this->company($target, $locale),
            'gaps' => $this->gaps($target, $locale),
            'plan' => $this->plan($target, $locale),
            'weekly' => $this->weekly($target, $locale),
            'retrospective' => $this->retrospective($target, $locale),
        };

        return [
            'title' => __('reports.titles.'.$type, [], $locale),
            'markdown' => $markdown,
        ];
    }

    protected function company(Target $target, string $locale): string
    {
        $target->loadMissing(['researchReports.findings.sources', 'requirements.skill']);
        $lines = [
            '# '.$target->company_name.' — '.$target->role_title,
            '',
            '## '.__('reports.company.summary', [], $locale),
            (string) ($target->researchReports->isEmpty() ? __('reports.company.no_summary', [], $locale) : $target->researchReports->first()->summary),
            '',
            '## '.__('reports.company.confirmed', [], $locale),
        ];

        $findings = $target->researchReports->flatMap->findings->where('user_verdict.value', 'confirmed');

        if ($findings->isEmpty()) {
            $lines[] = '- '.__('reports.company.no_findings', [], $locale);
        } else {
            foreach ($findings as $finding) {
                $source = $finding->sources->first();
                $lines[] = '- '.$finding->statement
                    .' ('.__('reports.confidence.'.$finding->confidence->value, [], $locale).')'
                    .($source?->url !== null ? ' — '.$source->url : '');
            }
        }

        $lines[] = '';
        $lines[] = '## '.__('reports.company.stack', [], $locale);
        $skills = $target->requirements->map(fn (Requirement $requirement): ?string => $requirement->skill?->slug)->filter()->unique();
        $lines[] = $skills->isEmpty() ? '- —' : '- '.$skills->implode(', ');

        return implode("\n", $lines)."\n";
    }

    protected function gaps(Target $target, string $locale): string
    {
        $target->loadMissing(['requirements.gap', 'requirements.skill']);
        $requirements = $target->requirements->filter(fn (Requirement $requirement): bool => $requirement->gap !== null)
            ->sortBy(fn (Requirement $requirement): int => (int) $requirement->gap?->priority_rank);

        $lines = [
            '# '.__('reports.gaps.title', [], $locale).' — '.$target->company_name,
            '',
            '## '.__('reports.gaps.open', [], $locale),
        ];

        if ($requirements->isEmpty()) {
            $lines[] = '- '.__('reports.gaps.none', [], $locale);
        } else {
            foreach ($requirements as $requirement) {
                $gap = $requirement->gap;
                $lines[] = '- **'.$requirement->description.'** · '
                    .__('reports.gaps.levels', ['current' => $gap?->current_level, 'target' => $gap?->target_level], $locale)
                    .' · '.__('reports.gaps.strategy', ['strategy' => (string) ($gap?->strategy->value ?? 'learn')], $locale)
                    .' · '.__('reports.gaps.hours', ['hours' => $gap->estimated_hours ?? 0], $locale);
            }
        }

        $mustHaves = $target->requirements->where('type.value', 'must_have');
        $lines[] = '';
        $lines[] = '## '.__('reports.gaps.must_haves', ['covered' => $mustHaves->filter(fn (Requirement $r): bool => (int) $r->current_level >= (int) $r->target_level)->count(), 'total' => $mustHaves->count()], $locale);

        return implode("\n", $lines)."\n";
    }

    protected function plan(Target $target, string $locale): string
    {
        $plan = $target->prepPlans()->with('phases')->latest('version')->first();
        $lines = [
            '# '.__('reports.plan.title', [], $locale).' — '.$target->company_name,
            '',
        ];

        if ($plan === null) {
            $lines[] = __('reports.plan.none', [], $locale);

            return implode("\n", $lines)."\n";
        }

        $lines[] = '- '.__('reports.plan.version', ['version' => $plan->version, 'status' => (string) $plan->status->value], $locale);
        $lines[] = '- '.__('reports.plan.dates', ['start' => $plan->start_date?->toDateString(), 'end' => $plan->target_ready_date?->toDateString()], $locale);
        $lines[] = '- '.__('reports.plan.hours', ['hours' => $plan->weekly_hours], $locale);
        $lines[] = '';
        $lines[] = '## '.__('reports.plan.phases', [], $locale);

        foreach ($plan->phases->sortBy('order') as $phase) {
            $tasks = PrepTask::query()->where('prep_phase_id', $phase->id)->get();
            $lines[] = '- **'.$phase->name.'** · '.$tasks->count().' '.__('reports.plan.tasks', [], $locale)
                .' · '.$tasks->where('status.value', 'done')->count().' '.__('reports.plan.done', [], $locale);
        }

        $next = PrepTask::query()->where('target_id', $target->id)
            ->where('status', '!=', 'done')
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        if ($next->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## '.__('reports.plan.next', [], $locale);
            foreach ($next as $task) {
                $lines[] = '- '.$task->title.' — '.$task->due_date?->toDateString();
            }
        }

        return implode("\n", $lines)."\n";
    }

    protected function weekly(Target $target, string $locale): string
    {
        $review = WeeklyReview::query()->where('target_id', $target->id)->latest('week_start')->first();
        $verdict = PeriodVerdict::query()
            ->where('user_id', $target->user_id)
            ->where('target_id', $target->id)
            ->where('period_type', 'week')
            ->latest('period_key')
            ->first();

        $lines = [
            '# '.__('reports.weekly.title', [], $locale).' — '.$target->company_name,
            '',
            '- '.__('reports.weekly.verdict', ['verdict' => $verdict !== null ? $verdict->verdict->value : 'pending', 'score' => $verdict !== null ? (float) $verdict->score : 0.0], $locale),
            '',
        ];

        if ($review === null) {
            $lines[] = __('reports.weekly.none', [], $locale);

            return implode("\n", $lines)."\n";
        }

        $lines[] = '## '.__('reports.weekly.summary', [], $locale);
        $lines[] = (string) $review->summary;
        $lines[] = '';
        $lines[] = '- **'.__('reports.weekly.worked', [], $locale).':** '.(string) $review->what_worked;
        $lines[] = '- **'.__('reports.weekly.failed', [], $locale).':** '.(string) $review->what_didnt;
        $lines[] = '- **'.__('reports.weekly.adjustments', [], $locale).':** '.(string) $review->adjustments;
        $lines[] = '';
        $lines[] = '## '.__('reports.weekly.next', [], $locale);
        $nextWeek = is_array($review->next_week_top3) ? $review->next_week_top3 : [];

        foreach ($nextWeek as $item) {
            $lines[] = '- '.$item;
        }

        return implode("\n", $lines)."\n";
    }

    protected function retrospective(Target $target, string $locale): string
    {
        $retro = is_array($target->retrospective) ? $target->retrospective : [];
        $lines = [
            '# '.__('reports.retrospective.title', [], $locale).' — '.$target->company_name,
            '',
            '- '.__('reports.retrospective.status', ['status' => (string) $target->status->value], $locale),
            '- '.__('reports.retrospective.closed', ['date' => $target->closed_at?->toDateString() ?? '—'], $locale),
            '',
            '## '.__('reports.retrospective.worked', [], $locale),
            (string) ($retro['what_worked'] ?? '—'),
            '',
            '## '.__('reports.retrospective.failed', [], $locale),
            (string) ($retro['what_failed'] ?? '—'),
            '',
            '## '.__('reports.retrospective.gaps', [], $locale),
        ];

        $gaps = is_array($retro['gaps'] ?? null) ? $retro['gaps'] : [];

        foreach ($gaps as $gap) {
            $lines[] = '- '.$gap;
        }

        $lines[] = '';
        $lines[] = '## '.__('reports.retrospective.lessons', [], $locale);
        $lines[] = (string) ($retro['lessons'] ?? '—');

        $applications = Application::query()->where('target_id', $target->id)->with('rounds')->get();
        if ($applications->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## '.__('reports.retrospective.pipeline', [], $locale);
            foreach ($applications as $application) {
                $lines[] = '- '.$application->status->value.' · '.$application->rounds->count().' '.__('reports.retrospective.rounds', [], $locale);
            }
        }

        return implode("\n", $lines)."\n";
    }
}
