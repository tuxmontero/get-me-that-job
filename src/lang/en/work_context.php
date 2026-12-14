<?php

declare(strict_types=1);

return [
    'profile_label' => 'Profile',
    'all_profiles' => 'All profiles',
    'target_label' => 'Target',
    'all_targets' => 'All its targets',
    'focus_mode' => 'Focus mode',
    'hours' => [
        'title' => 'Hours allocation',
        'heading' => 'Real capacity across targets',
        'subheading' => 'Your weekly hours are unique. Target hours are allocated and can never exceed the total.',
        'navigation' => 'Hours allocation',
        'action' => 'Hours allocation',
        'stats' => [
            'total' => 'Total hours',
            'allocated' => 'Allocated',
            'shared' => 'Shared',
            'remaining' => 'Free',
        ],
        'errors' => [
            'title' => 'The allocation cannot be saved',
            'over_allocated' => 'The sum exceeds your hours: total :total h, allocated :allocated h.',
            'banner' => ':over h overallocated. Free hours or pause a target.',
        ],
        'suggestion' => 'You have :hours free hours. Allocate them or keep them as a buffer.',
        'targets_heading' => 'Active targets',
        'targets_description' => 'Adjust allocated hours. Paused, rejected, withdrawn or accepted targets release their hours.',
        'empty' => 'No active targets',
        'empty_description' => 'Create a target to allocate hours.',
        'actions' => [
            'save' => 'Save allocation',
        ],
        'released_heading' => 'Released hours',
        'released_description' => 'These targets do not consume capacity; the app suggests redistributing their hours.',
        'notifications' => [
            'saved' => 'Hours allocation saved.',
        ],
    ],
];
