<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Periods\PeriodCloser;
use Illuminate\Console\Command;

class ClosePeriods extends Command
{
    protected $signature = 'gmtj:periods:close {--user= : User id or email}';

    protected $description = 'Close due daily and weekly periods idempotently';

    public function handle(PeriodCloser $closer): int
    {
        $user = null;
        $identifier = $this->option('user');

        if (is_string($identifier) && $identifier !== '') {
            $user = User::query()
                ->when(ctype_digit($identifier), fn ($query) => $query->whereKey((int) $identifier), fn ($query) => $query->where('email', $identifier))
                ->first();

            if ($user === null) {
                $this->error('User not found.');

                return self::FAILURE;
            }
        }

        $closed = $closer->closeAll($user);
        $this->info("Closed {$closed} periods.");

        return self::SUCCESS;
    }
}
