<?php

namespace App\Services\Portability;

use App\Models\Application;
use App\Models\Contact;
use App\Models\PrepPhase;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\ResearchFinding;
use App\Models\ResearchReport;
use App\Models\ResearchSource;
use App\Models\Target;

class TargetExporter
{
    /** @return array<string, mixed> */
    public function export(Target $target): array
    {
        $target->load([
            'requirements.skill',
            'requirements.examTopics',
            'researchReports.findings.sources',
            'prepPlans.phases',
            'applications.rounds',
            'applicationMaterials',
            'contacts',
        ]);

        /** @var PrepPlan|null $plan */
        $plan = $target->prepPlans->sortByDesc('version')->first();

        return [
            'schema_version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'target' => [
                'company_name' => $target->company_name,
                'company_website' => $target->company_website,
                'role_title' => $target->role_title,
                'role_family' => $target->role_family->value,
                'seniority' => $target->seniority?->value,
                'location' => $target->location,
                'work_mode' => $target->work_mode->value,
                'job_posting_url' => $target->job_posting_url,
                'job_description' => $target->job_description,
                'salary_range' => $target->salary_range,
                'source' => $target->source,
                'referral_contact' => $target->referral_contact,
                'process_language' => $target->process_language,
                'application_deadline' => $target->application_deadline?->toDateString(),
                'target_ready_date' => $target->target_ready_date?->toDateString(),
                'weekly_hours' => $target->weekly_hours,
                'weekly_hours_allocation' => $target->weekly_hours_allocation,
                'priority' => $target->priority,
                'status' => $target->status->value,
                'template_key' => $target->template_key,
                'known_company_notes' => $target->known_company_notes,
                'retrospective' => $target->retrospective,
                'closed_at' => $target->closed_at?->toIso8601String(),
            ],
            'requirements' => $target->requirements->map(fn (Requirement $requirement): array => [
                'description' => $requirement->description,
                'type' => $requirement->type->value,
                'origin' => $requirement->origin->value,
                'evidence_quote' => $requirement->evidence_quote,
                'target_level' => $requirement->target_level,
                'current_level' => $requirement->current_level,
                'weight' => $requirement->weight,
                'status' => $requirement->status->value,
                'skill_slug' => $requirement->skill?->slug,
                'exam_topic_slugs' => $requirement->examTopics->pluck('slug')->values()->all(),
            ])->values()->all(),
            'research' => $target->researchReports->map(fn (ResearchReport $report): array => [
                'kind' => $report->kind->value,
                'summary' => $report->summary,
                'status' => $report->status->value,
                'generated_at' => $report->generated_at?->toIso8601String(),
                'findings' => $report->findings->map(fn (ResearchFinding $finding): array => [
                    'statement' => $finding->statement,
                    'category' => $finding->category,
                    'confidence' => $finding->confidence->value,
                    'user_verdict' => $finding->user_verdict->value,
                    'user_note' => $finding->user_note,
                    'relevance' => $finding->relevance,
                    'sources' => $finding->sources->map(fn (ResearchSource $source): array => [
                        'url' => $source->url,
                        'title' => $source->title,
                        'publisher' => $source->publisher,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
            'plan' => $plan !== null ? [
                'version' => $plan->version,
                'status' => $plan->status->value,
                'weekly_hours' => $plan->weekly_hours,
                'start_date' => $plan->start_date?->toDateString(),
                'target_ready_date' => $plan->target_ready_date?->toDateString(),
                'focus' => $plan->focus,
                'phases' => $plan->phases->sortBy('order')->values()->map(fn (PrepPhase $phase): array => [
                    'name' => $phase->name,
                    'order' => $phase->order,
                    'start_date' => $phase->start_date?->toDateString(),
                    'end_date' => $phase->end_date?->toDateString(),
                    'focus' => $phase->focus,
                    'exit_criteria' => $phase->exit_criteria,
                    'tasks' => PrepTask::query()->where('prep_phase_id', $phase->id)->get()->map(fn (PrepTask $task): array => [
                        'title' => $task->title,
                        'type' => $task->type->value,
                        'description' => $task->description,
                        'estimated_hours' => $task->estimated_hours,
                        'actual_hours' => $task->actual_hours,
                        'due_date' => $task->due_date?->toDateString(),
                        'status' => $task->status->value,
                    ])->values()->all(),
                ])->values()->all(),
            ] : null,
            'applications' => $target->applications->map(fn (Application $application): array => [
                'applied_on' => $application->applied_on?->toDateString(),
                'channel' => $application->channel,
                'status' => $application->status->value,
                'cover_letter' => $application->cover_letter,
                'follow_up_sent_on' => $application->follow_up_sent_on?->toDateString(),
                'rounds' => $application->rounds->map(fn ($round): array => [
                    'round_type' => $round->round_type->value,
                    'scheduled_at' => $round->scheduled_at?->toIso8601String(),
                    'interviewers' => $round->interviewers,
                    'prep_checklist' => $round->prep_checklist,
                    'debrief' => $round->debrief,
                    'outcome' => $round->outcome,
                    'follow_up_sent_on' => $round->follow_up_sent_on?->toDateString(),
                ])->values()->all(),
            ])->values()->all(),
            'materials' => $target->applicationMaterials->map(fn ($material): array => [
                'type' => $material->type->value,
                'language' => $material->language,
                'content' => $material->content,
                'version' => $material->version,
                'keyword_coverage' => $material->keyword_coverage,
                'status' => $material->status,
            ])->values()->all(),
            'contacts' => $target->contacts->map(fn (Contact $contact): array => [
                'name' => $contact->name,
                'company' => $contact->company,
                'position' => $contact->position,
                'relationship' => $contact->relationship,
                'channel' => $contact->channel,
                'last_interaction_on' => $contact->last_interaction_on?->toDateString(),
                'next_action' => $contact->next_action,
                'next_action_on' => $contact->next_action_on?->toDateString(),
                'notes' => $contact->notes,
            ])->values()->all(),
        ];
    }
}
