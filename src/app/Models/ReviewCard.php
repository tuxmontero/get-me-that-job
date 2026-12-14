<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\ReviewCardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $state
 * @property int|null $step
 * @property float|null $stability
 * @property float|null $difficulty
 * @property Carbon|null $due_at
 * @property Carbon|null $last_review_at
 * @property Carbon|null $buried_until
 * @property int $reps
 * @property int $lapses
 * @property int $user_id
 */
class ReviewCard extends Model
{
    /** @use HasFactory<ReviewCardFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'stability' => 'float',
            'difficulty' => 'float',
            'due_at' => 'datetime',
            'last_review_at' => 'datetime',
            'buried_until' => 'datetime',
            'step' => 'integer',
            'reps' => 'integer',
            'lapses' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<ReviewLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(ReviewLog::class);
    }
}
