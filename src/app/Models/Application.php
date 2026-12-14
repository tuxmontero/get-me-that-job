<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'applied_on' => 'date',
        ];
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return HasMany<InterviewRound, $this> */
    public function rounds(): HasMany
    {
        return $this->hasMany(InterviewRound::class);
    }

    /** @return BelongsTo<CandidateCv, $this> */
    public function cv(): BelongsTo
    {
        return $this->belongsTo(CandidateCv::class, 'cv_version_id');
    }
}
