<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Notifications\ReminderService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class NotificationSettings extends Page
{
    protected static ?string $slug = 'notification-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 32;

    protected string $view = 'filament.pages.notification-settings';

    public string $timezone = 'Europe/Amsterdam';

    public bool $notify_email = true;

    public bool $notify_ntfy = false;

    public string $ntfy_topic = '';

    public string $notification_webhook_url = '';

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->timezone = $user->timezone ?: (string) config('app.timezone', 'Europe/Amsterdam');
        $this->notify_email = (bool) $user->notify_email;
        $this->notify_ntfy = (bool) $user->notify_ntfy;
        $this->ntfy_topic = (string) ($user->ntfy_topic ?? '');
        $this->notification_webhook_url = (string) ($user->notification_webhook_url ?? '');
    }

    public function getTitle(): string|Htmlable
    {
        return __('settings.notifications.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('settings.notifications.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('settings.notifications.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.notifications.navigation');
    }

    public function save(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->validate([
            'timezone' => ['required', 'timezone'],
            'ntfy_topic' => ['nullable', 'string', 'max:255'],
            'notification_webhook_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $user->update([
            'timezone' => $this->timezone,
            'notify_email' => $this->notify_email,
            'notify_ntfy' => $this->notify_ntfy,
            'ntfy_topic' => $this->ntfy_topic !== '' ? $this->ntfy_topic : null,
            'notification_webhook_url' => $this->notification_webhook_url !== '' ? $this->notification_webhook_url : null,
        ]);

        Notification::make()->title(__('settings.notifications.saved'))->success()->send();
    }

    public function testNtfy(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $ok = app(ReminderService::class)->sendNtfy($user, [
            'title' => __('settings.notifications.test_title'),
            'body' => __('settings.notifications.test_body'),
        ]);

        Notification::make()
            ->title($ok ? __('settings.notifications.test_sent') : __('settings.notifications.test_failed'))
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }
}
