<?php

namespace App\Services\Verdicts\Criteria;

use App\Models\BankQuestion;
use App\Models\DailyCommitment;
use App\Models\DailyLog;
use App\Models\ExamSession;
use App\Models\Gap;
use App\Models\InterviewQuestion;
use App\Models\MockInterview;
use App\Models\PortfolioProject;
use App\Models\PracticeAttempt;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\ReviewCard;
use App\Models\Story;
use App\Models\SuccessCriterion;
use App\Models\WeeklyObjective;
use App\Services\Verdicts\EvaluationContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class CountQueryRunner
{
    /**
     * @var array<string, array{model: class-string, user: bool, target: bool}>
     */
    protected const ENTITIES = [
        'daily_logs' => ['model' => DailyLog::class, 'user' => true, 'target' => true],
        'daily_commitments' => ['model' => DailyCommitment::class, 'user' => true, 'target' => true],
        'weekly_objectives' => ['model' => WeeklyObjective::class, 'user' => true, 'target' => true],
        'prep_tasks' => ['model' => PrepTask::class, 'user' => true, 'target' => true],
        'requirements' => ['model' => Requirement::class, 'user' => false, 'target' => true],
        'gaps' => ['model' => Gap::class, 'user' => false, 'target' => true],
        'stories' => ['model' => Story::class, 'user' => true, 'target' => false],
        'portfolio_projects' => ['model' => PortfolioProject::class, 'user' => true, 'target' => false],
        'practice_attempts' => ['model' => PracticeAttempt::class, 'user' => true, 'target' => false],
        'mock_interviews' => ['model' => MockInterview::class, 'user' => true, 'target' => true],
        'exam_sessions' => ['model' => ExamSession::class, 'user' => true, 'target' => true],
        'review_cards' => ['model' => ReviewCard::class, 'user' => true, 'target' => false],
        'interview_questions' => ['model' => InterviewQuestion::class, 'user' => false, 'target' => true],
        'bank_questions' => ['model' => BankQuestion::class, 'user' => false, 'target' => false],
        'success_criteria' => ['model' => SuccessCriterion::class, 'user' => true, 'target' => true],
    ];

    /** @var array<int, string> */
    protected const FILTER_COLUMNS = [
        'status', 'type', 'result', 'category', 'difficulty', 'is_mandatory', 'mode', 'origin',
        'strategy', 'self_grade', 'confidence', 'user_verdict', 'round_type', 'level', 'accepted_risk',
        'answer_origin', 'source', 'language', 'priority',
    ];

    /** @var array<int, string> */
    protected const DISTINCT_COLUMNS = [
        'id', 'requirement_id', 'skill_id', 'exam_topic_id', 'bank_question_id', 'prep_task_id',
        'story_id', 'portfolio_project_id',
    ];

    /** @param array<string, mixed> $query */
    public function run(array $query, EvaluationContext $context): int
    {
        $entity = $query['entity'] ?? null;

        if (! is_string($entity) || ! array_key_exists($entity, self::ENTITIES)) {
            throw new InvalidArgumentException("Unsupported count entity [{$entity}].");
        }

        $definition = self::ENTITIES[$entity];
        /** @var class-string $model */
        $model = $definition['model'];

        /** @var Builder<Model> $builder */
        $builder = $model::query();

        if ($definition['user']) {
            $builder->where('user_id', $context->user->id);
        }

        if ($definition['target'] && $context->target !== null) {
            $builder->where('target_id', $context->target->id);
        }

        $this->applyFilters($builder, $query['filters'] ?? []);
        $this->applyPeriod($builder, $query['period'] ?? null, $context);

        $distinct = $query['distinct'] ?? null;

        if ($distinct !== null) {
            if (! is_string($distinct) || ! in_array($distinct, self::DISTINCT_COLUMNS, true)) {
                throw new InvalidArgumentException("Unsupported distinct column [{$distinct}].");
            }

            return (int) $builder->distinct()->count($distinct);
        }

        return (int) $builder->count();
    }

    /** @param Builder<Model> $builder */
    protected function applyFilters(Builder $builder, mixed $filters): void
    {
        if (! is_array($filters)) {
            throw new InvalidArgumentException('Filters must be an array.');
        }

        foreach ($filters as $filter) {
            if (! is_array($filter) || ! isset($filter['column'], $filter['value'])) {
                throw new InvalidArgumentException('Each filter requires a column and value.');
            }

            $column = $filter['column'];
            $operator = (string) ($filter['operator'] ?? 'eq');
            $value = $filter['value'];

            if (! is_string($column) || ! in_array($column, self::FILTER_COLUMNS, true)) {
                throw new InvalidArgumentException("Unsupported filter column [{$column}].");
            }

            match ($operator) {
                'eq', '=' => $builder->where($column, '=', $value),
                'neq', '!=' => $builder->where($column, '!=', $value),
                'gte', '>=' => $builder->where($column, '>=', $value),
                'lte', '<=' => $builder->where($column, '<=', $value),
                'gt', '>' => $builder->where($column, '>', $value),
                'lt', '<' => $builder->where($column, '<', $value),
                'in' => $builder->whereIn($column, is_array($value) ? $value : [$value]),
                'not_in' => $builder->whereNotIn($column, is_array($value) ? $value : [$value]),
                'null' => $builder->whereNull($column),
                'not_null' => $builder->whereNotNull($column),
                default => throw new InvalidArgumentException("Unsupported operator [{$operator}]."),
            };
        }
    }

    /** @param Builder<Model> $builder */
    protected function applyPeriod(Builder $builder, mixed $period, EvaluationContext $context): void
    {
        if ($period === null) {
            return;
        }

        if (! is_array($period) || ! isset($period['column'])) {
            throw new InvalidArgumentException('The period requires a column.');
        }

        $column = $period['column'];

        if (! is_string($column) || ! in_array($column, ['log_date', 'commit_date', 'week_start', 'due_date', 'attempted_at', 'held_at', 'finished_at', 'applied_on', 'created_at', 'updated_at'], true)) {
            throw new InvalidArgumentException("Unsupported period column [{$column}].");
        }

        $scope = (string) ($period['scope'] ?? 'current_period');
        $start = $context->periodStart;
        $end = $context->periodEnd;

        if ($scope === 'all') {
            return;
        }

        if ($scope === 'custom') {
            $start = CarbonImmutable::parse($period['from'] ?? $context->periodStart, $context->timezone())->startOfDay();
            $end = CarbonImmutable::parse($period['to'] ?? $context->periodEnd, $context->timezone())->endOfDay();
        } elseif (! in_array($scope, ['current_day', 'current_week', 'current_period'], true)) {
            throw new InvalidArgumentException("Unsupported period scope [{$scope}].");
        }

        $builder->whereBetween($column, [$start->toDateString(), $end->toDateString()]);
    }
}
