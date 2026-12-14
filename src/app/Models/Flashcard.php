<?php

namespace App\Models;

use App\Enums\FlashcardType;
use Database\Factories\FlashcardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Flashcard extends Model
{
    /** @use HasFactory<FlashcardFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'media' => 'array',
            'tags' => 'array',
            'type' => FlashcardType::class,
        ];
    }

    /** @return BelongsTo<Deck, $this> */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    /** @return BelongsTo<Flashcard, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_flashcard_id');
    }

    /** @return HasMany<Flashcard, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_flashcard_id');
    }

    /** @return HasMany<ReviewCard, $this> */
    public function reviewCards(): HasMany
    {
        return $this->hasMany(ReviewCard::class, 'reviewable_id')
            ->where('reviewable_type', self::class);
    }
}
