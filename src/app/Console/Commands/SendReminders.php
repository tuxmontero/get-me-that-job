<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Notifications\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'gmtj:remind {--user= : User id or email}';

    protected $description = 'Dispatch due reminders through the configured channels';

    public function handle(ReminderService $reminders): int
    {
        $users = User::query()
            ->when($this->option('user') !== null, function ($query): void {
                $identifier = (string) $this->option('user');
                $query->when(ctype_digit($identifier), fn ($inner) => $inner->whereKey((int) $identifier), fn ($inner) => $inner->where('email', $identifier));
            })
            ->get();

        $sent = 0;

        foreach ($users as $user) {
            $sent += $reminders->dispatch($user);
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
