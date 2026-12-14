<?php

namespace App\Models;

use App\Enums\Confidence;
use App\Enums\FindingVerdict;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Confidence $confidence
 * @property FindingVerdict $user_verdict
 * @property string $statement
 * @property string|null $category
 * @property string|null $user_note
 * @property int $relevance
 */
class ResearchFinding extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'confidence' => Confidence::class,
            'user_verdict' => FindingVerdict::class,
            'relevance' => 'integer',
        ];
    }

    /** @return BelongsTo<ResearchReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(ResearchReport::class, 'research_report_id');
    }

    /** @return BelongsToMany<ResearchSource, $this> */
    public function sources(): BelongsToMany
    {
        return $this->belongsToMany(ResearchSource::class);
    }
}
