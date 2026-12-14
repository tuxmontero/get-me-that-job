<?php

namespace App\Models;

use App\Enums\RequirementOrigin;
use App\Enums\RequirementStatus;
use App\Enums\RequirementType;
use Database\Factories\RequirementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property RequirementType $type
 * @property RequirementOrigin $origin
 * @property RequirementStatus $status
 * @property int $target_level
 * @property int|null $current_level
 * @property float $weight
 * @property int|null $skill_id
 * @property Skill|null $skill
 * @property Gap|null $gap
 * @property Target $target
 */
class Requirement extends Model
{
    /** @use HasFactory<RequirementFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => RequirementType::class,
            'origin' => RequirementOrigin::class,
            'status' => RequirementStatus::class,
            'target_level' => 'integer',
            'current_level' => 'integer',
            'weight' => 'float',
            'assessed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return BelongsTo<Skill, $this> */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    /** @return HasOne<Gap, $this> */
    public function gap(): HasOne
    {
        return $this->hasOne(Gap::class);
    }

    /** @return BelongsToMany<ExamTopic, $this> */
    public function examTopics(): BelongsToMany
    {
        return $this->belongsToMany(ExamTopic::class, 'requirement_exam_topic');
    }

    /** @return BelongsToMany<Story, $this> */
    public function stories(): BelongsToMany
    {
        return $this->belongsToMany(Story::class, 'story_requirement');
    }

    /** @return BelongsToMany<PortfolioProject, $this> */
    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class);
    }

    /** @return HasMany<PrepTask, $this> */
    public function prepTasks(): HasMany
    {
        return $this->hasMany(PrepTask::class);
    }
}
