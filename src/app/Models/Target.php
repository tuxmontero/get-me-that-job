<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Enums\RoleFamily;
use App\Enums\Seniority;
use App\Enums\TargetStatus;
use App\Enums\WorkMode;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Database\Factories\TargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function verdictTitle(): string
    {
        return $this->company_name.' · '.$this->role_title;
    }
}
