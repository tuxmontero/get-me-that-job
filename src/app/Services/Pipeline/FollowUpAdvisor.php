<?php

namespace App\Services\Pipeline;

use App\Models\Application;
use App\Models\InterviewRound;
use App\Models\User;
use App\Services\Materials\MaterialsWriter;
use Carbon\CarbonImmutable;

class FollowUpAdvisor
{
    public function __construct(protected MaterialsWriter $writer) {}

    /** @return array<int, array<string, mixed>> */
    public function suggestions(User $user, string $locale = 'es'): array
    {
        $applicationDays = max(1, (int) config('gmtj.follow_up.application_days', 7));
        $interviewDays = max(1, (int) config('gmtj.follow_up.interview_days', 2));
        $today = CarbonImmutable::now()->startOfDay();
        $suggestions = [];

        $applications = Application::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['applied', 'screening'])
            ->whereNull('follow_up_sent_on')
            ->whereNotNull('applied_on')
            ->with('target')
            ->get();

        foreach ($applications as $application) {
            $applied = CarbonImmutable::parse($application->applied_on)->startOfDay();
            $days = (int) $applied->diffInDays($today);

            if ($days < $applicationDays) {
                continue;
            }

            $suggestions[] = [
                'kind' => 'application',
                'application_id' => $application->id,
                'target' => $application->target?->company_name,
                'role' => $application->target?->role_title,
                'days' => $days,
                'subject' => __('materials.follow_up.subject', ['role' => $application->target?->role_title], $locale),
                'body' => $this->writer->followUpEmail($application, $locale),
            ];
        }

        $rounds = InterviewRound::query()
            ->whereHas('application', fn ($query) => $query->where('user_id', $user->id))
            ->whereNull('follow_up_sent_on')
            ->whereNull('outcome')
            ->whereNotNull('scheduled_at')
            ->with('application.target')
            ->get();

        foreach ($rounds as $round) {
            $scheduled = CarbonImmutable::parse($round->scheduled_at)->startOfDay();
            $days = (int) $scheduled->diffInDays($today);

            if ($days < $interviewDays) {
                continue;
            }

            $target = $round->application?->target;
            $suggestions[] = [
                'kind' => 'interview',
                'application_id' => $round->application_id,
                'round_id' => $round->id,
                'target' => $target?->company_name,
                'role' => $target?->role_title,
                'days' => $days,
                'subject' => __('materials.thank_you.subject', ['company' => $target?->company_name], $locale),
                'body' => $target !== null ? $this->writer->thankYouEmail($target, $locale) : '',
            ];
        }

        usort($suggestions, fn (array $a, array $b): int => $b['days'] <=> $a['days']);

        return $suggestions;
    }

    /** @param array<string, mixed> $suggestion */
    public function markSent(array $suggestion): void
    {
        if (($suggestion['kind'] ?? null) === 'application' && isset($suggestion['application_id'])) {
            Application::query()->whereKey($suggestion['application_id'])->update(['follow_up_sent_on' => now()->toDateString()]);
        }

        if (isset($suggestion['round_id'])) {
            InterviewRound::query()->whereKey($suggestion['round_id'])->update(['follow_up_sent_on' => now()->toDateString()]);
        }
    }
}
