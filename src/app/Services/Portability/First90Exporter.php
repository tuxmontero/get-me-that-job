<?php

namespace App\Services\Portability;

use App\Models\Requirement;
use App\Models\ResearchFinding;
use App\Models\Target;
use App\Models\UserSkill;

class First90Exporter
{
    /** @return array<string, mixed> */
    public function export(Target $target): array
    {
        $target->load([
            'user',
            'requirements.skill',
            'requirements.gap',
            'researchReports.findings.sources',
            'applications.rounds',
            'contacts',
        ]);

        $findings = $target->researchReports->flatMap->findings
            ->where('user_verdict.value', 'confirmed')
            ->values();

        $stakeholders = $target->contacts->map(fn ($contact): array => [
            'name' => $contact->name,
            'role' => $contact->position,
            'relationship' => $contact->relationship,
            'source' => 'contact',
        ]);

        $roundInterviewers = $target->applications->flatMap->rounds
            ->flatMap(fn ($round): array => is_array($round->interviewers) ? $round->interviewers : [])
            ->filter(fn (mixed $person): bool => is_array($person) && isset($person['name']))
            ->map(fn (array $person): array => [
                'name' => (string) $person['name'],
                'role' => (string) ($person['role'] ?? ''),
                'relationship' => 'interviewer',
                'source' => 'interview',
            ]);

        $expectations = $target->applications->flatMap->rounds
            ->filter(fn ($round): bool => is_array($round->debrief) && $round->debrief !== [])
            ->map(fn ($round): array => [
                'round' => $round->round_type->value,
                'outcome' => $round->outcome,
                'notes' => (string) (data_get($round->debrief, 'notes') ?? json_encode($round->debrief, JSON_UNESCAPED_UNICODE)),
            ])
            ->values();

        return [
            'schema_version' => '1.0',
            'generated_at' => now()->toIso8601String(),
            'person' => [
                'name' => $target->user->name,
                'target_role' => $target->role_title,
                'company' => $target->company_name,
            ],
            'company' => [
                'name' => $target->company_name,
                'website' => $target->company_website,
                'confirmed_research' => $findings->map(fn (ResearchFinding $finding): array => [
                    'statement' => $finding->statement,
                    'confidence' => $finding->confidence->value,
                    'sources' => $finding->sources->pluck('url')->values()->all(),
                ])->all(),
            ],
            'stakeholders' => $stakeholders->concat($roundInterviewers)->unique('name')->values()->all(),
            'role_expectations' => $expectations->all(),
            'learning_goals' => $target->requirements
                ->filter(fn (Requirement $requirement): bool => $requirement->gap !== null)
                ->map(fn (Requirement $requirement): array => [
                    'title' => $requirement->description,
                    'why' => $requirement->evidence_quote,
                    'current_level' => $requirement->gap?->current_level,
                    'target_level' => $requirement->gap?->target_level,
                    'strategy' => $requirement->gap?->strategy?->value,
                    'estimated_hours' => $requirement->gap?->estimated_hours,
                ])
                ->values()
                ->all(),
            'stack' => $this->stack($target),
            'interview_context' => $target->applications->flatMap->rounds->map(fn ($round): array => [
                'round' => $round->round_type->value,
                'scheduled_at' => $round->scheduled_at?->toIso8601String(),
                'interviewers' => is_array($round->interviewers) ? $round->interviewers : [],
                'outcome' => $round->outcome,
                'debrief' => $round->debrief,
            ])->values()->all(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function stack(Target $target): array
    {
        $levels = $target->user->userSkills()->get()->keyBy('skill_id');

        return $target->requirements
            ->filter(fn (Requirement $requirement): bool => $requirement->skill !== null)
            ->unique(fn (Requirement $requirement): int => (int) $requirement->skill_id)
            ->map(function (Requirement $requirement) use ($levels): array {
                $userSkill = $levels->get($requirement->skill_id);
                $skill = $requirement->skill;

                return [
                    'name' => is_array($skill?->name) ? (string) ($skill->name['en'] ?? $skill->name['es'] ?? $skill->slug) : (string) $skill?->slug,
                    'category' => $skill?->category?->value,
                    'level' => $userSkill instanceof UserSkill ? (int) $userSkill->level : 0,
                ];
            })
            ->values()
            ->all();
    }
}
