<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSetting extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'web_search_enabled' => 'boolean',
            'web_search_max_results' => 'integer',
            'web_search_include_domains' => 'array',
            'web_search_exclude_domains' => 'array',
            'provider_privacy_only' => 'boolean',
            'monthly_budget_usd' => 'float',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
