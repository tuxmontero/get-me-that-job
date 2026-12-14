<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'stability_before' => 'float',
            'stability_after' => 'float',
            'difficulty_before' => 'float',
            'difficulty_after' => 'float',
            'elapsed_days' => 'integer',
            'scheduled_days' => 'integer',
            'duration_ms' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ReviewCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(ReviewCard::class, 'review_card_id');
    }
}
