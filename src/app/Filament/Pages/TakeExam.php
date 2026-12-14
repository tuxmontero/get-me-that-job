<?php

namespace App\Filament\Pages;

use App\Enums\QuestionType;
use App\Enums\ReviewRating;
use App\Jobs\EvaluateExamAnswerJob;
use App\Models\BankQuestion;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\TopicMastery;
use App\Models\User;
use App\Services\Domain\ReadinessIndex;
use App\Services\Exams\AdaptiveSelector;
use App\Services\Exams\ExamEvaluator;
use App\Services\Exams\MasteryCalculator;
use App\Services\Exams\ObjectiveGrader;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class TakeExam extends Page
{
    protected static ?string $slug = 'exam';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected string $view = 'filament.pages.take-exam';

    public ?ExamSession $session = null;

    public ?int $currentAnswerId = null;

    public string $answerInput = '';

    public bool $showAnswer = false;

    public ?string $feedback = null;

    public bool $finished = false;

    public ?int $pendingAiAnswerId = null;

    public bool $aiPending = false;

    public function mount(): void
    {
        $id = request()->query('session');

        if (! is_numeric($id)) {
            $this->redirect(Exams::getUrl());

            return;
        }

        $session = ExamSession::query()
            ->where('user_id', Auth::id())
            ->with('answers.question.topics')
            ->find((int) $id);

        if ($session === null) {
            $this->redirect(Exams::getUrl());

            return;
        }

        $this->session = $session;
        $this->finished = $session->finished_at !== null;
        $this->currentAnswerId = $this->currentAnswer()?->id;
    }

    public function getTitle(): string|Htmlable
    {
        return __('bank.exam.take_title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return $this->session?->mode?->getLabel();
    }

    public function getSubheading(): string|Htmlable|null
    {
        if ($this->session === null) {
            return null;
        }

        return __('bank.exam.progress', [
            'answered' => $this->session->answers()->whereNotNull('answer')->count(),
            'total' => $this->session->answers()->count(),
        ]);
    }

    public function currentAnswer(): ?ExamAnswer
    {
        if ($this->session === null) {
            return null;
        }

        return $this->session->answers()
            ->where(function ($query): void {
                $query->whereNull('answer')
                    ->orWhere(function ($inner): void {
                        $inner->whereNotNull('answer')
                            ->whereNull('self_grade')
                            ->whereNull('is_correct')
                            ->whereNull('ai_score');
                    });
            })
            ->orderBy('id')
            ->first();
    }

    public function currentQuestion(): ?BankQuestion
    {
        return $this->currentAnswer()?->question;
    }

    public function submitAnswer(ObjectiveGrader $grader): void
    {
        $answer = $this->currentAnswer();

        if ($answer === null || trim($this->answerInput) === '') {
            return;
        }

        $question = $answer->question;
        $parsed = $this->parseAnswer($question->type, $this->answerInput);
        $grade = $grader->grade($question, $parsed);

        if (! $grade->graded) {
            $answer->update(['answer' => $this->answerInput, 'is_correct' => null]);

            $run = $this->session !== null
                ? app(ExamEvaluator::class)->queue($answer, $this->session)
                : null;

            if ($run !== null) {
                $this->pendingAiAnswerId = $answer->id;
                $this->aiPending = true;
                $this->showAnswer = false;
                $this->feedback = __('bank.exam.ai_evaluating');
                EvaluateExamAnswerJob::dispatch($answer->id, $run->id)->onQueue('ai');

                return;
            }

            $this->showAnswer = true;
            $this->feedback = __('bank.exam.self_grade_hint');

            return;
        }

        $answer->update([
            'answer' => $this->answerInput,
            'is_correct' => (bool) $grade->isCorrect,
            'ai_score' => null,
        ]);

        $this->showAnswer = false;
        $this->answerInput = '';
        $this->feedback = null;
        $this->advance();
    }

    public function selfGrade(string $grade): void
    {
        $answer = $this->currentAnswer();
        $rating = ReviewRating::tryFrom($grade);

        if ($answer === null || $rating === null) {
            return;
        }

        $answer->update([
            'self_grade' => $rating,
            'ai_score' => null,
            'is_correct' => null,
        ]);

        $this->showAnswer = false;
        $this->answerInput = '';
        $this->feedback = null;
        $this->advance();
    }

    public function advance(): void
    {
        $session = $this->session;

        if ($session === null) {
            return;
        }

        if ($session->mode->value === 'adaptive' && $session->answers()->count() < $session->question_count) {
            $answered = $session->answers()->get();
            $last = $answered->sortByDesc('id')->first();
            $recent = $answered->map(fn (ExamAnswer $answer): ?float => $answer->is_correct !== null
                ? ($answer->is_correct ? 1.0 : 0.0)
                : ($answer->self_grade !== null ? config('gmtj.exam.self_grade_scores.'.$answer->self_grade->value, 0.5) : null))->filter(fn (mixed $score): bool => $score !== null)->values()->all();

            $difficulty = app(AdaptiveSelector::class)->nextDifficulty((int) ($last !== null ? $last->difficulty_at_time : 2), $recent);
            $excluded = $answered->pluck('bank_question_id')->all();
            $question = app(AdaptiveSelector::class)->selectQuestion($difficulty, $excluded, is_array($session->topics) ? $session->topics : []);

            if ($question !== null) {
                $session->answers()->create([
                    'bank_question_id' => $question->id,
                    'difficulty_at_time' => $difficulty,
                ]);
            }
        }

        $this->currentAnswerId = $this->currentAnswer()?->id;

        if ($this->currentAnswerId === null) {
            $this->finish();
        }
    }

    public function nextQuestion(): void
    {
        $this->showAnswer = false;
        $this->feedback = null;
        $this->advance();
    }

    public function refreshAiEvaluation(): void
    {
        if ($this->pendingAiAnswerId === null) {
            return;
        }

        $answer = ExamAnswer::query()->find($this->pendingAiAnswerId);

        if ($answer === null) {
            $this->aiPending = false;

            return;
        }

        if ($answer->ai_score !== null) {
            $this->aiPending = false;
            $this->pendingAiAnswerId = null;
            $this->showAnswer = true;
            $this->feedback = __('bank.exam.ai_feedback', [
                'score' => number_format((float) $answer->ai_score, 1),
                'feedback' => (string) $answer->feedback,
            ]);

            return;
        }

        if (is_array($answer->rubric_breakdown) && isset($answer->rubric_breakdown['error'])) {
            $this->aiPending = false;
            $this->pendingAiAnswerId = null;
            $this->feedback = (string) $answer->rubric_breakdown['error'];
            $this->showAnswer = true;
        }
    }

    public function finish(): void
    {
        $session = $this->session;

        if ($session === null || $session->finished_at !== null) {
            $this->finished = true;

            return;
        }

        $answers = $session->answers()->get();
        $scores = $answers->map(function (ExamAnswer $answer): ?float {
            if ($answer->is_correct !== null) {
                return $answer->is_correct ? 1.0 : 0.0;
            }

            if ($answer->ai_score !== null) {
                return (float) $answer->ai_score / 5;
            }

            if ($answer->self_grade !== null) {
                return (float) config('gmtj.exam.self_grade_scores.'.$answer->self_grade->value, 0.5);
            }

            return null;
        })->filter(fn (?float $score): bool => $score !== null);

        $score = $scores->isEmpty() ? 0.0 : (float) $scores->avg() * 100;

        $session->update([
            'finished_at' => now(),
            'score' => round($score, 2),
        ]);

        $user = $session->user;

        if ($user instanceof User) {
            app(MasteryCalculator::class)->recalculate($user);

            $levels = TopicMastery::query()
                ->where('user_id', $user->id)
                ->whereIn('exam_topic_id', is_array($session->topics) ? $session->topics : [])
                ->get()
                ->mapWithKeys(fn (TopicMastery $mastery): array => [
                    $mastery->exam_topic_id => $mastery->estimated_level,
                ])
                ->all();

            $session->update(['estimated_levels' => $levels]);

            if ($session->target !== null) {
                $readiness = app(ReadinessIndex::class)->calculate($session->target);
                $session->target->update(['readiness_index' => $readiness->index]);
            }
        }

        $this->finished = true;
        $this->currentAnswerId = null;
    }

    protected function parseAnswer(QuestionType $type, string $answer): mixed
    {
        if ($type === QuestionType::MultipleChoice) {
            return is_numeric($answer) ? (int) $answer : $answer;
        }

        if ($type === QuestionType::MultiSelect || $type === QuestionType::Ordering) {
            return array_values(array_filter(array_map('intval', explode(',', $answer)), fn (int $value): bool => $value >= 0));
        }

        if ($type === QuestionType::TrueFalse) {
            return $answer;
        }

        return $answer;
    }
}
