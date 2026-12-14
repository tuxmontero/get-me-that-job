<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Enums\RoleFamily;
use App\Enums\Seniority;
use App\Enums\TargetStatus;
use App\Enums\WorkMode;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Carbon\Carbon;
use Database\Factories\TargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $company_name
 * @property string $role_title
 * @property string|null $location
 * @property string|null $salary_range
 * @property RoleFamily $role_family
 * @property Seniority|null $seniority
 * @property WorkMode $work_mode
 * @property TargetStatus $status
 * @property Carbon|null $application_deadline
 * @property Carbon|null $target_ready_date
 * @property float|null $weekly_hours
 * @property float|null $weekly_hours_allocation
 * @property int $candidate_profile_id
 * @property CandidateProfile $candidateProfile
 * @property float|null $readiness_index
 * @property string|null $process_language
 * @property int|null $id
 * @property int $user_id
 * @property Carbon|null $closed_at
 * @property array<string, mixed>|null $retrospective
 */
class Target extends Model implements HasSuccessCriteria
{
    /** @use HasFactory<TargetFactory> */
    use HasFactory, HasSuccessCriteriaRelation, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role_family' => RoleFamily::class,
            'seniority' => Seniority::class,
            'work_mode' => WorkMode::class,
            'status' => TargetStatus::class,
            'application_deadline' => 'date',
            'target_ready_date' => 'date',
            'priority' => 'integer',
            'readiness_index' => 'float',
            'ai_budget_usd' => 'float',
            'weekly_hours' => 'float',
            'weekly_hours_allocation' => 'float',
            'research_requested' => 'boolean',
            'closed_at' => 'datetime',
            'retrospective' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<CandidateProfile, $this> */
    public function candidateProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class);
    }

    /** @return HasMany<Requirement, $this> */
    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class);
    }

    /** @return HasMany<ResearchReport, $this> */
    public function researchReports(): HasMany
    {
        return $this->hasMany(ResearchReport::class);
    }

    /** @return BelongsToMany<PrepTask, $this> */
    public function prepTasks(): BelongsToMany
    {
        return $this->belongsToMany(PrepTask::class, 'prep_task_target')->withPivot('hours_shared');
    }

    /** @return HasMany<PrepPlan, $this> */
    public function prepPlans(): HasMany
    {
        return $this->hasMany(PrepPlan::class);
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return HasMany<Contact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /** @return HasMany<ApplicationMaterial, $this> */
    public function applicationMaterials(): HasMany
    {
        return $this->hasMany(ApplicationMaterial::class);
    }

    /** @return HasMany<InterviewQuestion, $this> */
    public function interviewQuestions(): HasMany
    {
        return $this->hasMany(InterviewQuestion::class);
    }

    /** @return HasMany<PeriodVerdict, $this> */
    public function periodVerdicts(): HasMany
    {
        return $this->hasMany(PeriodVerdict::class);
    }

    public function verdictTitle(): string
    {
        return $this->company_name.' · '.$this->role_title;
    }
}
