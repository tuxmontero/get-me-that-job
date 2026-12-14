<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Services\Ai\AiRunner;
use App\Services\Ai\ProfileParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ParseProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $runId) {}

    public function handle(AiRunner $runner, ProfileParser $parser): void
    {
        $run = AiRun::query()->find($this->runId);

        if ($run === null) {
            return;
        }

        $run = $runner->execute($run);

        if ($run->status->value === 'completed') {
            $parser->apply($run);
        }
    }

    public function failed(Throwable $exception): void
    {
        $run = AiRun::query()->find($this->runId);

        if ($run !== null && $run->status->value !== 'failed') {
            $run->update([
                'status' => 'failed',
                'error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
        }
    }
}
