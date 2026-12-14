<?php

namespace App\Models;

use App\Enums\RoundType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property RoundType $round_type
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $follow_up_sent_on
 */
class InterviewRound extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'round_type' => RoundType::class,
            'scheduled_at' => 'datetime',
            'interviewers' => 'array',
            'prep_checklist' => 'array',
            'debrief' => 'array',
            'follow_up_sent_on' => 'date',
        ];
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
