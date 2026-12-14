<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopicMasterySnapshot extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'score' => 'float'];
    }
}
