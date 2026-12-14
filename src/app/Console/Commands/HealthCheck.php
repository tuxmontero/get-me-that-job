<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthCheck extends Command
{
    protected $signature = 'app:health';

    protected $description = 'Check database and Redis connectivity';

    public function handle(): int
    {
        try {
            DB::select('select 1');
        } catch (Throwable $exception) {
            $this->error('Database check failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        try {
            Redis::connection()->ping();
        } catch (Throwable $exception) {
            $this->error('Redis check failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Application is healthy.');

        return self::SUCCESS;
    }
}
