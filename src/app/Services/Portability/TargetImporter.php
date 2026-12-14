<?php

namespace App\Services\Portability;

use App\Enums\ApplicationStatus;
use App\Enums\MaterialType;
use App\Enums\PrepTaskStatus;
use App\Enums\PrepTaskType;
use App\Enums\ResearchReportStatus;
use App\Enums\RoundType;
use App\Enums\TargetStatus;
use App\Models\Application;
use App\Models\ApplicationMaterial;
use App\Models\CandidateProfile;
use App\Models\Contact;
use App\Models\ExamTopic;
use App\Models\PrepPhase;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\ResearchFinding;
use App\Models\ResearchReport;
use App\Models\ResearchSource;
use App\Models\Skill;
use App\Models\Target;
use App\Models\User;
use App\Services\Domain\GapCalculator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TargetImporter
{
    /** @param array<string, mixed> $payload */
    public function import(array $payload, User $user): Target
    {
        $data = $payload['target'] ?? null;

        if (! is_array($data) || ! isset($data['company_name'], $data['role_title'], $data['job_description'])) {
            throw new InvalidArgumentException(__('portability.errors.invalid'));
        }

        return DB::transaction(function () use ($payload, $data, $user): Target {
            $profile = $this->profileFor($user, (string) ($data['role_family'] ?? 'generic'));

            $target = Target::query()->create([
                'user_id' => $user->id,
                'candidate_profile_id' => $profile->id,
                'company_name' => $data['company_name'],
                'company_website' => $data['company_website'] ?? null,
                'role_title' => $data['role_title'],
                'role_family' => $data['role_family'] ?? 'generic',
                'seniority' => $data['seniority'] ?? null,
                'location' => $data['location'] ?? null,
                'work_mode' => $data['work_mode'] ?? 'remote',
                'job_posting_url' => $data['job_posting_url'] ?? null,
                'job_description' => $data['job_description'],
                'salary_range' => $data['salary_range'] ?? null,
                'source' => $data['source'] ?? null,
                'referral_contact' => $data['referral_contact'] ?? null,
                'process_language' => $data['process_language'] ?? 'es',
                'application_deadline' => $data['application_deadline'] ?? null,
                'target_ready_date' => $data['target_ready_date'] ?? null,
                'weekly_hours' => $data['weekly_hours'] ?? null,
                'weekly_hours_allocation' => $data['weekly_hours_allocation'] ?? null,
                'priority' => $data['priority'] ?? 3,
                'status' => $data['status'] ?? TargetStatus::Researching->value,
                'template_key' => $data['template_key'] ?? null,
                'known_company_notes' => $data['known_company_notes'] ?? null,
                'retrospective' => $data['retrospective'] ?? null,
                'closed_at' => $data['closed_at'] ?? null,
            ]);

            $this->requirements($target, is_array($payload['requirements'] ?? null) ? $payload['requirements'] : []);
            $this->research($target, is_array($payload['research'] ?? null) ? $payload['research'] : []);
            $this->plan($target, $user, is_array($payload['plan'] ?? null) ? $payload['plan'] : null);
            $this->applications($target, $user, is_array($payload['applications'] ?? null) ? $payload['applications'] : []);
            $this->materials($target, $user, is_array($payload['materials'] ?? null) ? $payload['materials'] : []);
            $this->contacts($target, $user, is_array($payload['contacts'] ?? null) ? $payload['contacts'] : []);
            app(GapCalculator::class)->sync($target);

            return $target->refresh();
        });
    }

    protected function profileFor(User $user, string $roleFamily): CandidateProfile
    {
        $profile = CandidateProfile::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->first();

        return $profile ?? CandidateProfile::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'role_family' => $roleFamily,
            'default_language' => $user->locale ?? 'es',
            'is_default' => true,
        ]);
    }

    /** @param array<int, mixed> $rows */
    protected function requirements(Target $target, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['description'])) {
                continue;
            }

            $skill = isset($row['skill_slug']) ? Skill::query()->where('slug', $row['skill_slug'])->first() : null;
            $requirement = Requirement::query()->create([
                'target_id' => $target->id,
                'skill_id' => $skill?->id,
                'description' => (string) $row['description'],
                'type' => $row['type'] ?? 'must_have',
                'origin' => $row['origin'] ?? 'job_description',
                'evidence_quote' => $row['evidence_quote'] ?? null,
                'target_level' => $row['target_level'] ?? 2,
                'current_level' => $row['current_level'] ?? null,
                'weight' => $row['weight'] ?? 1,
                'status' => $row['status'] ?? 'accepted',
            ]);

            $topicIds = ExamTopic::query()
                ->whereIn('slug', is_array($row['exam_topic_slugs'] ?? null) ? $row['exam_topic_slugs'] : [])
                ->pluck('id')
                ->all();

            if ($topicIds !== []) {
                $requirement->examTopics()->sync($topicIds);
            }
        }
    }

    /** @param array<int, mixed> $rows */
    protected function research(Target $target, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $report = ResearchReport::query()->create([
                'target_id' => $target->id,
                'kind' => $row['kind'] ?? 'company',
                'summary' => $row['summary'] ?? null,
                'status' => $row['status'] ?? ResearchReportStatus::Proposed->value,
                'generated_at' => $row['generated_at'] ?? null,
            ]);

            foreach (is_array($row['findings'] ?? null) ? $row['findings'] : [] as $findingRow) {
                if (! is_array($findingRow) || ! isset($findingRow['statement'])) {
                    continue;
                }

                $finding = ResearchFinding::query()->create([
                    'research_report_id' => $report->id,
                    'statement' => $findingRow['statement'],
                    'category' => $findingRow['category'] ?? null,
                    'confidence' => $findingRow['confidence'] ?? 'low',
                    'user_verdict' => $findingRow['user_verdict'] ?? 'pending',
                    'user_note' => $findingRow['user_note'] ?? null,
                    'relevance' => $findingRow['relevance'] ?? 3,
                ]);

                foreach (is_array($findingRow['sources'] ?? null) ? $findingRow['sources'] : [] as $sourceRow) {
                    if (! is_array($sourceRow) || ! isset($sourceRow['url'])) {
                        continue;
                    }

                    $source = ResearchSource::query()->firstOrCreate(
                        ['url' => $sourceRow['url']],
                        [
                            'title' => $sourceRow['title'] ?? null,
                            'publisher' => $sourceRow['publisher'] ?? null,
                            'retrieved_at' => now(),
                        ],
                    );
                    $finding->sources()->syncWithoutDetaching([$source->id]);
                }
            }
        }
    }

    /** @param array<string, mixed>|null $data */
    protected function plan(Target $target, User $user, ?array $data): void
    {
        if ($data === null) {
            return;
        }

        $plan = PrepPlan::query()->create([
            'target_id' => $target->id,
            'user_id' => $user->id,
            'version' => $data['version'] ?? 1,
            'status' => $data['status'] ?? 'draft',
            'weekly_hours' => $data['weekly_hours'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'target_ready_date' => $data['target_ready_date'] ?? null,
            'focus' => $data['focus'] ?? null,
            'committed_at' => now(),
        ]);

        foreach (is_array($data['phases'] ?? null) ? $data['phases'] : [] as $phaseRow) {
            if (! is_array($phaseRow)) {
                continue;
            }

            $phase = PrepPhase::query()->create([
                'prep_plan_id' => $plan->id,
                'name' => $phaseRow['name'] ?? 'Phase',
                'order' => $phaseRow['order'] ?? 1,
                'start_date' => $phaseRow['start_date'] ?? null,
                'end_date' => $phaseRow['end_date'] ?? null,
                'focus' => $phaseRow['focus'] ?? null,
                'exit_criteria' => $phaseRow['exit_criteria'] ?? null,
            ]);

            foreach (is_array($phaseRow['tasks'] ?? null) ? $phaseRow['tasks'] : [] as $taskRow) {
                if (! is_array($taskRow) || ! isset($taskRow['title'])) {
                    continue;
                }

                PrepTask::query()->create([
                    'prep_phase_id' => $phase->id,
                    'user_id' => $user->id,
                    'target_id' => $target->id,
                    'type' => PrepTaskType::tryFrom((string) ($taskRow['type'] ?? 'learn')) ?? PrepTaskType::Learn,
                    'title' => $taskRow['title'],
                    'description' => $taskRow['description'] ?? null,
                    'estimated_hours' => $taskRow['estimated_hours'] ?? null,
                    'actual_hours' => $taskRow['actual_hours'] ?? 0,
                    'due_date' => $taskRow['due_date'] ?? null,
                    'status' => PrepTaskStatus::tryFrom((string) ($taskRow['status'] ?? 'proposed')) ?? PrepTaskStatus::Proposed,
                    'source' => 'imported',
                ]);
            }
        }
    }

    /** @param array<int, mixed> $rows */
    protected function applications(Target $target, User $user, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $application = Application::query()->create([
                'target_id' => $target->id,
                'user_id' => $user->id,
                'applied_on' => $row['applied_on'] ?? null,
                'channel' => $row['channel'] ?? null,
                'status' => ApplicationStatus::tryFrom((string) ($row['status'] ?? 'draft')) ?? ApplicationStatus::Draft,
                'cover_letter' => $row['cover_letter'] ?? null,
                'follow_up_sent_on' => $row['follow_up_sent_on'] ?? null,
            ]);

            foreach (is_array($row['rounds'] ?? null) ? $row['rounds'] : [] as $roundRow) {
                if (! is_array($roundRow)) {
                    continue;
                }

                $application->rounds()->create([
                    'round_type' => RoundType::tryFrom((string) ($roundRow['round_type'] ?? 'technical')) ?? RoundType::Technical,
                    'scheduled_at' => $roundRow['scheduled_at'] ?? null,
                    'interviewers' => $roundRow['interviewers'] ?? null,
                    'prep_checklist' => $roundRow['prep_checklist'] ?? null,
                    'debrief' => $roundRow['debrief'] ?? null,
                    'outcome' => $roundRow['outcome'] ?? null,
                    'follow_up_sent_on' => $roundRow['follow_up_sent_on'] ?? null,
                ]);
            }
        }
    }

    /** @param array<int, mixed> $rows */
    protected function materials(Target $target, User $user, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $type = MaterialType::tryFrom((string) ($row['type'] ?? 'cover_letter')) ?? MaterialType::CoverLetter;

            ApplicationMaterial::query()->create([
                'target_id' => $target->id,
                'user_id' => $user->id,
                'type' => $type,
                'language' => $row['language'] ?? 'es',
                'content' => $row['content'] ?? null,
                'version' => $row['version'] ?? 1,
                'keyword_coverage' => $row['keyword_coverage'] ?? null,
                'status' => $row['status'] ?? 'draft',
            ]);
        }
    }

    /** @param array<int, mixed> $rows */
    protected function contacts(Target $target, User $user, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['name'])) {
                continue;
            }

            Contact::query()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'name' => $row['name'],
                'company' => $row['company'] ?? null,
                'position' => $row['position'] ?? null,
                'relationship' => $row['relationship'] ?? null,
                'channel' => $row['channel'] ?? null,
                'last_interaction_on' => $row['last_interaction_on'] ?? null,
                'next_action' => $row['next_action'] ?? null,
                'next_action_on' => $row['next_action_on'] ?? null,
                'notes' => $row['notes'] ?? null,
            ]);
        }
    }
}
