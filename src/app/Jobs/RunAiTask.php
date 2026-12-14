<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Services\Ai\AiRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunAiTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $runId) {}

    public function handle(AiRunner $runner): void
    {
        $run = AiRun::query()->find($this->runId);

        if ($run === null) {
            return;
        }

        $runner->execute($run);
    }
}
