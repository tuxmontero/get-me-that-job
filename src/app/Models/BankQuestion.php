<?php

namespace App\Models;

use App\Enums\AnswerOrigin;
use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use Database\Factories\BankQuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property QuestionType $type
 * @property Difficulty $difficulty
 * @property array<string, mixed>|null $correct_answer
 * @property array<string, mixed>|null $options
 */
class BankQuestion extends Model
{
    /** @use HasFactory<BankQuestionFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'difficulty' => Difficulty::class,
            'options' => 'array',
            'correct_answer' => 'array',
            'key_points' => 'array',
            'references' => 'array',
            'answer_origin' => AnswerOrigin::class,
            'status' => QuestionStatus::class,
        ];
    }

    /** @return BelongsTo<QuestionSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(QuestionSource::class, 'question_source_id');
    }

    /** @return BelongsToMany<ExamTopic, $this> */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(ExamTopic::class);
    }

    /** @return HasMany<QuestionAnnotation, $this> */
    public function annotations(): HasMany
    {
        return $this->hasMany(QuestionAnnotation::class);
    }

    /** @return HasMany<ExamAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    /** @return HasMany<ReviewCard, $this> */
    public function reviewCards(): HasMany
    {
        return $this->hasMany(ReviewCard::class, 'reviewable_id')
            ->where('reviewable_type', self::class);
    }
}
