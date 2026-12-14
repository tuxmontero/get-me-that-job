<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Database\Factories\DailyCommitmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailyCommitment extends Model implements HasSuccessCriteria
{
    /** @use HasFactory<DailyCommitmentFactory> */
    use HasFactory, HasSuccessCriteriaRelation, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'commit_date' => 'date',
            'order' => 'integer',
            'weight' => 'float',
            'locked_at' => 'datetime',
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

    /** @return BelongsTo<PrepTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(PrepTask::class, 'prep_task_id');
    }
}
