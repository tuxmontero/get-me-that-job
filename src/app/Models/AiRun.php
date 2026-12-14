<?php

namespace App\Models;

use App\Enums\AiRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property AiRunStatus $status
 * @property array<string, mixed>|null $response
 * @property array<string, mixed>|null $payload
 * @property array<int, mixed>|null $web_results
 * @property float $cost_usd
 * @property float $estimated_cost_usd
 * @property int $input_tokens
 * @property int $output_tokens
 * @property bool $cached
 * @property bool $used_web_search
 * @property int|null $target_id
 * @property int $user_id
 * @property string $task
 * @property string|null $model
 */
class AiRun extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => AiRunStatus::class,
            'web_results' => 'array',
            'response' => 'array',
            'payload' => 'array',
            'cost_usd' => 'float',
            'estimated_cost_usd' => 'float',
            'duration_ms' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cached' => 'boolean',
            'used_web_search' => 'boolean',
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

    /** @return BelongsTo<AiRun, $this> */
    public function cacheSource(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cache_source_id');
    }
}
