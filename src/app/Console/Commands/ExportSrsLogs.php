<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Exams\SrsOptimizer;
use Illuminate\Console\Command;

class ExportSrsLogs extends Command
{
    protected $signature = 'gmtj:srs:export {user : User id or email}';

    protected $description = 'Export FSRS review logs to the optimizer bind mount';

    public function handle(SrsOptimizer $optimizer): int
    {
        $user = $this->resolveUser((string) $this->argument('user'));

        if ($user === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $count = $optimizer->exportLogs($user);
        $this->info("Exported {$count} reviews to ".$optimizer->path('review_logs.csv'));

        return self::SUCCESS;
    }

    protected function resolveUser(string $identifier): ?User
    {
        return User::query()
            ->when(ctype_digit($identifier), fn ($query) => $query->whereKey((int) $identifier), fn ($query) => $query->where('email', $identifier))
            ->first();
    }
}
