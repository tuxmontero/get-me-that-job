<?php

namespace App\Services\Notifications;

use App\Models\DailyCommitment;
use App\Models\InterviewRound;
use App\Models\Target;
use App\Models\User;
use App\Models\WeeklyReview;
use App\Notifications\ReminderNotification;
use App\Services\Ai\AiBudget;
use App\Services\Pipeline\FollowUpAdvisor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ReminderService
{
    public function __construct(
        protected AiBudget $budget,
        protected FollowUpAdvisor $followUps,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function forUser(User $user, ?CarbonImmutable $now = null): array
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'UTC');
        $now = $now ?? CarbonImmutable::now($timezone);
        $target = $user->activeTarget ?? Target::query()->where('user_id', $user->id)->whereNotIn('status', ['accepted', 'rejected', 'withdrawn'])->latest('id')->first();
        $locale = in_array($user->locale, ['es', 'en'], true) ? $user->locale : 'es';
        $reminders = [];

        if ($target instanceof Target) {
            $url = '/target?target='.$target->id;

            if (DailyCommitment::query()->where('target_id', $target->id)->whereDate('commit_date', $now->toDateString())->doesntExist()) {
                $reminders[] = $this->reminder('commitments_missing', 'commitments', $locale, $url, ['company' => $target->company_name]);
            }

            $hoursBefore = max(1, (int) config('gmtj.periods.reminder_hours_before_close', 4));
            $pendingCriteria = DailyCommitment::query()
                ->where('target_id', $target->id)
                ->whereDate('commit_date', $now->toDateString())
                ->whereHas('successCriteria', fn ($query) => $query->where('result', 'pending'))
                ->count();

            if ($pendingCriteria > 0 && $now->hour >= max(0, 24 - $hoursBefore)) {
                $reminders[] = $this->reminder('criteria_without_evidence', 'criteria', $locale, $url, ['count' => $pendingCriteria]);
            }

            if ($now->isSunday() && WeeklyReview::query()->where('target_id', $target->id)->whereDate('week_start', $now->startOfWeek()->toDateString())->doesntExist()) {
                $reminders[] = $this->reminder('weekly_review', 'weekly_review', $locale, $url);
            }

            if ($target->application_deadline !== null) {
                $days = (int) $now->startOfDay()->diffInDays(CarbonImmutable::parse($target->application_deadline)->startOfDay());
                if ($days >= 0 && $days <= 3) {
                    $reminders[] = $this->reminder('application_deadline', 'deadline', $locale, $url, ['days' => $days, 'company' => $target->company_name]);
                }
            }
        }

        $rounds = InterviewRound::query()
            ->whereHas('application', fn ($query) => $query->where('user_id', $user->id))
            ->whereBetween('scheduled_at', [$now, $now->addHours(48)])
            ->with('application.target')
            ->get();

        foreach ($rounds as $round) {
            $reminders[] = $this->reminder('interview_48h', 'interview', $locale, '/pipeline', [
                'company' => $round->application?->target?->company_name,
                'round' => $round->round_type->getLabel(),
                'when' => $round->scheduled_at?->toDayDateTimeString(),
            ]);
        }

        foreach ($this->followUps->suggestions($user, $locale) as $suggestion) {
            $reminders[] = $this->reminder('follow_up', 'follow_up', $locale, '/pipeline', [
                'company' => $suggestion['target'],
                'days' => $suggestion['days'],
            ]);
        }

        if ($this->budget->status($user)['warning'] === true) {
            $status = $this->budget->status($user);
            $reminders[] = $this->reminder('ai_budget', 'budget', $locale, '/ai-usage', [
                'spent' => number_format((float) ($status['monthly_spend'] ?? 0), 2),
                'limit' => number_format((float) ($status['monthly_limit'] ?? 0), 2),
            ]);
        }

        return $reminders;
    }

    public function dispatch(User $user): int
    {
        $sent = 0;
        $date = CarbonImmutable::now($user->timezone ?: (string) config('app.timezone'))->toDateString();

        foreach ($this->forUser($user) as $reminder) {
            $cacheKey = 'reminder:'.$user->id.':'.$reminder['key'].':'.$date;

            if (! Cache::add($cacheKey, true, now()->addHours(20))) {
                continue;
            }

            $user->notify(new ReminderNotification($reminder));
            $this->sendNtfy($user, $reminder);
            $this->sendWebhook($user, $reminder);
            $sent++;
        }

        return $sent;
    }

    /** @param array<string, mixed> $reminder */
    public function sendNtfy(User $user, array $reminder): bool
    {
        if (! (bool) $user->notify_ntfy || blank($user->ntfy_topic)) {
            return false;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['Title' => (string) ($reminder['title'] ?? 'Get Me That Job')])
                ->withBody((string) ($reminder['body'] ?? ''), 'text/plain')
                ->post('https://ntfy.sh/'.$user->ntfy_topic);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $reminder */
    protected function sendWebhook(User $user, array $reminder): void
    {
        if (blank($user->notification_webhook_url)) {
            return;
        }

        try {
            Http::timeout(8)->post($user->notification_webhook_url, $reminder);
        } catch (Throwable) {
            // A broken webhook must never block the app.
        }
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function reminder(string $key, string $type, string $locale, string $url, array $params = []): array
    {
        return [
            'key' => $key,
            'type' => $type,
            'title' => __('notifications.reminders.'.$key.'.title', $params, $locale),
            'body' => __('notifications.reminders.'.$key.'.body', $params, $locale),
            'url' => $url,
        ];
    }
}
