<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
