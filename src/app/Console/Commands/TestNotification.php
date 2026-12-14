<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\ReminderNotification;
use App\Services\Notifications\ReminderService;
use Illuminate\Console\Command;

class TestNotification extends Command
{
    protected $signature = 'gmtj:notify:test {user=1}';

    protected $description = 'Send a test notification through the configured channels';

    public function handle(ReminderService $reminders): int
    {
        $identifier = (string) $this->argument('user');
        $user = User::query()
            ->when(ctype_digit($identifier), fn ($query) => $query->whereKey((int) $identifier), fn ($query) => $query->where('email', $identifier))
            ->first();

        if ($user === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $user->notify(new ReminderNotification([
            'key' => 'test',
            'type' => 'test',
            'title' => __('settings.notifications.test_title', [], $user->locale),
            'body' => __('settings.notifications.test_body', [], $user->locale),
            'url' => '/',
        ]));

        $ntfy = $reminders->sendNtfy($user, [
            'title' => __('settings.notifications.test_title', [], $user->locale),
            'body' => __('settings.notifications.test_body', [], $user->locale),
        ]);

        $this->info($ntfy ? 'Notification and ntfy sent.' : 'Notification sent (ntfy disabled or failed).');

        return self::SUCCESS;
    }
}
