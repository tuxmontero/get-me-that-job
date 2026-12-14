<?php

namespace App\Services\Pipeline;

use App\Enums\TargetStatus;
use App\Models\ProfileSuggestion;
use App\Models\Target;

class TargetClosure
{
    /**
     * @param  array{what_worked?: string, what_failed?: string, gaps?: array<int, string>, lessons?: string}  $retrospective
     */
    public function close(Target $target, TargetStatus $status, array $retrospective): Target
    {
        $target->update([
            'status' => $status,
            'closed_at' => now(),
            'retrospective' => [
                'what_worked' => (string) ($retrospective['what_worked'] ?? ''),
                'what_failed' => (string) ($retrospective['what_failed'] ?? ''),
                'gaps' => array_values(array_filter(array_map('strval', $retrospective['gaps'] ?? []))),
                'lessons' => (string) ($retrospective['lessons'] ?? ''),
                'closed_at' => now()->toIso8601String(),
            ],
        ]);

        /** @var array<int, string> $gaps */
        $gaps = $target->retrospective['gaps'] ?? [];

        foreach ($gaps as $gap) {
            ProfileSuggestion::query()->create([
                'user_id' => $target->user_id,
                'kind' => 'retrospective_gap',
                'payload' => [
                    'text' => $gap,
                    'target' => $target->company_name.' · '.$target->role_title,
                ],
                'status' => 'proposed',
            ]);
        }

        return $target->refresh();
    }
}
