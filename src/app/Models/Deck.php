<?php

namespace App\Models;

use Database\Factories\DeckFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deck extends Model
{
    /** @use HasFactory<DeckFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'redistributable' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Deck, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Deck, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Flashcard, $this> */
    public function cards(): HasMany
    {
        return $this->hasMany(Flashcard::class);
    }

    /** @return BelongsTo<ExamTopic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(ExamTopic::class, 'exam_topic_id');
    }

    /** @return BelongsTo<Skill, $this> */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return array<string, mixed> */
    public function effectiveSettings(): array
    {
        $own = is_array($this->settings) ? $this->settings : [];
        $parent = $this->parent?->effectiveSettings() ?? [];

        return array_merge($parent, array_filter($own, fn (mixed $value): bool => $value !== null));
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->effectiveSettings()[$key] ?? $default;
    }
}
