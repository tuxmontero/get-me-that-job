<?php

namespace App\Models;

use App\Enums\ExamMode;
use Carbon\Carbon;
use Database\Factories\ExamSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Carbon|null $finished_at
 */
/**
 * @property ExamMode $mode
 * @property array<int, mixed>|null $topics
 * @property string $language
 * @property int $question_count
 * @property int|null $time_limit_minutes
 * @property Carbon|null $finished_at
 * @property float|null $score
 * @property int $user_id
 */
class ExamSession extends Model
{
    /** @use HasFactory<ExamSessionFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mode' => ExamMode::class,
            'topics' => 'array',
            'estimated_levels' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'score' => 'float',
            'ai_used' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return HasMany<ExamAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }
}
