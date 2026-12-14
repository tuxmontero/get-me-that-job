<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReminderNotification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $reminder */
    public function __construct(public array $reminder) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ((bool) data_get($notifiable, 'notify_email', false)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->reminder['type'] ?? 'reminder',
            'title' => $this->reminder['title'] ?? '',
            'body' => $this->reminder['body'] ?? '',
            'url' => $this->reminder['url'] ?? null,
            'key' => $this->reminder['key'] ?? null,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject((string) ($this->reminder['title'] ?? __('notifications.default_subject')))
            ->line((string) ($this->reminder['body'] ?? ''));

        if (! empty($this->reminder['url'])) {
            $message->action(__('notifications.open'), url((string) $this->reminder['url']));
        }

        return $message;
    }
}
