<?php

declare(strict_types=1);

return [
    'notifications' => [
        'title' => 'Notifications',
        'heading' => 'Notifications and timezone',
        'subheading' => 'Filament always stores the notification in the app; email, ntfy and webhook are optional.',
        'navigation' => 'Notifications',
        'channels' => 'Channels',
        'channels_description' => 'The timezone decides day closing and reminder timing.',
        'timezone' => 'Timezone',
        'email' => 'Also send by email',
        'ntfy' => 'Send to ntfy',
        'ntfy_topic' => 'ntfy topic',
        'webhook' => 'Webhook (optional)',
        'save' => 'Save',
        'saved' => 'Preferences saved.',
        'test_ntfy' => 'Test ntfy',
        'test_title' => 'Get Me That Job test',
        'test_body' => 'If you see this, ntfy is configured correctly.',
        'test_sent' => 'ntfy notification sent.',
        'test_failed' => 'Could not send the ntfy notification.',
    ],
];
