<?php

namespace App\Services\Pipeline;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class PipelineBoard
{
    /** @return array<string, array{label: string, applications: Collection<int, Application>}> */
    public function columns(User $user, ?int $targetId = null): array
    {
        $applications = Application::query()
            ->where('user_id', $user->id)
            ->when($targetId !== null, fn ($query) => $query->where('target_id', $targetId))
            ->with(['target', 'rounds'])
            ->orderByDesc('updated_at')
            ->get();

        $columns = [];

        foreach (ApplicationStatus::cases() as $status) {
            $columns[$status->value] = [
                'label' => $status->getLabel(),
                'applications' => $applications->where('status', $status)->values(),
            ];
        }

        return $columns;
    }

    public function move(Application $application, ApplicationStatus $status): Application
    {
        $data = ['status' => $status];

        if ($status === ApplicationStatus::Applied && $application->applied_on === null) {
            $data['applied_on'] = now()->toDateString();
        }

        $application->update($data);

        return $application->refresh();
    }

    /** @return array<string, int> */
    public function summary(User $user, ?int $targetId = null): array
    {
        $query = Application::query()->where('user_id', $user->id)
            ->when($targetId !== null, fn ($q) => $q->where('target_id', $targetId));

        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->whereIn('status', ['applied', 'screening', 'interviewing', 'offer'])->count(),
            'interviews' => (clone $query)->whereHas('rounds', fn ($rounds) => $rounds->whereNotNull('scheduled_at'))->count(),
        ];
    }
}
