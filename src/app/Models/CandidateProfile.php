<?php

namespace App\Models;

use App\Enums\RoleFamily;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string|null $headline
 * @property string|null $summary
 * @property float|null $years_experience
 * @property string|null $current_role
 * @property string|null $location
 * @property string|null $work_authorization
 * @property float|null $weekly_hours_available
 * @property array<int, mixed>|null $preferred_study_days
 * @property array<string, mixed>|null $links
 * @property array<int, mixed>|null $languages
 * @property string|null $cv_text
 * @property string $name
 * @property RoleFamily $role_family
 * @property string $default_language
 * @property bool $is_default
 * @property string|null $color
 * @property string|null $icon
 * @property int $user_id
 */
class CandidateProfile extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'links' => 'array',
            'preferred_study_days' => 'array',
            'languages' => 'array',
            'years_experience' => 'float',
            'weekly_hours_available' => 'float',
            'role_family' => RoleFamily::class,
            'is_default' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CandidateCv, $this> */
    public function cvs(): HasMany
    {
        return $this->hasMany(CandidateCv::class);
    }

    /** @return BelongsToMany<ProfileExperience, $this> */
    public function experiences(): BelongsToMany
    {
        return $this->belongsToMany(ProfileExperience::class, 'candidate_profile_experience')
            ->withPivot(['order', 'highlight'])
            ->orderByPivot('order');
    }

    /** @return BelongsToMany<Story, $this> */
    public function stories(): BelongsToMany
    {
        return $this->belongsToMany(Story::class, 'candidate_profile_story')
            ->withPivot(['order', 'highlight'])
            ->orderByPivot('order');
    }

    /** @return BelongsToMany<PortfolioProject, $this> */
    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class, 'candidate_profile_portfolio_project')
            ->withPivot(['order', 'highlight'])
            ->orderByPivot('order');
    }

    /** @return HasMany<Target, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    /**
     * @param  Builder<CandidateProfile>  $query
     * @return Builder<CandidateProfile>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
