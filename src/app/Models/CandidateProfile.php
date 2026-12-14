<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** @return HasMany<ProfileExperience, $this> */
    public function experiences(): HasMany
    {
        return $this->hasMany(ProfileExperience::class);
    }
}
