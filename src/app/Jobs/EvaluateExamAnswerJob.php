<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Models\ExamAnswer;
use App\Services\Ai\AiRunner;
use App\Services\Exams\ExamEvaluator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class EvaluateExamAnswerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $answerId, public int $runId) {}

    public function handle(AiRunner $runner, ExamEvaluator $evaluator): void
    {
        $answer = ExamAnswer::query()->find($this->answerId);
        $run = AiRun::query()->find($this->runId);

        if ($answer === null || $run === null) {
            return;
        }

        $run = $runner->execute($run);

        if ($run->status->value === 'completed') {
            $evaluator->apply($run, $answer);
        } else {
            $evaluator->markFailed($answer, (string) ($run->error ?? 'AI exam evaluation failed.'));
        }
    }

    public function failed(Throwable $exception): void
    {
        $answer = ExamAnswer::query()->find($this->answerId);

        if ($answer !== null) {
            app(ExamEvaluator::class)->markFailed($answer, $exception->getMessage());
        }
    }
}
