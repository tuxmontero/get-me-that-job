<?php

namespace App\Models;

use App\Enums\RoundType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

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
