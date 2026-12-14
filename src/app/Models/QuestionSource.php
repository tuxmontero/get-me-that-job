<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionSource extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'redistributable' => 'boolean',
            'allows_derivatives' => 'boolean',
            'enabled' => 'boolean',
            'last_imported_at' => 'datetime',
        ];
    }

    /** @return HasMany<BankQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(BankQuestion::class);
    }
}
