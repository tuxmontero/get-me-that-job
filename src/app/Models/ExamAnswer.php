<?php

namespace App\Models;

use App\Enums\ReviewRating;
use Database\Factories\ExamAnswerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ReviewRating|null $self_grade
 * @property float|null $ai_score
 */
/**
 * @property bool|null $is_correct
 * @property ReviewRating|null $self_grade
 * @property float|null $ai_score
 * @property int $difficulty_at_time
 * @property int $bank_question_id
 */
class ExamAnswer extends Model
{
    /** @use HasFactory<ExamAnswerFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'self_grade' => ReviewRating::class,
            'ai_score' => 'float',
            'rubric_breakdown' => 'array',
            'covered_points' => 'array',
            'missing_points' => 'array',
            'misconceptions' => 'array',
            'follow_ups' => 'array',
            'difficulty_at_time' => 'integer',
        ];
    }

    /** @return BelongsTo<ExamSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    /** @return BelongsTo<BankQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(BankQuestion::class, 'bank_question_id');
    }
}
