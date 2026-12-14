<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Models\User;
use App\Services\Ai\AiRunner;
use App\Services\Exams\TopicMapper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class BuildTopicDeckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $runId, public int $userId, public string $locale = 'es') {}

    public function handle(TopicMapper $mapper, AiRunner $runner): void
    {
        $run = AiRun::query()->find($this->runId);
        $user = User::query()->find($this->userId);

        if ($run === null || $user === null) {
            return;
        }

        $run = $runner->execute($run);
        $mapper->apply($run, $user, $this->locale);
    }

    public function failed(?Throwable $exception): void
    {
        AiRun::query()->whereKey($this->runId)->update(['error' => mb_substr((string) $exception?->getMessage(), 0, 2000)]);
    }
}
