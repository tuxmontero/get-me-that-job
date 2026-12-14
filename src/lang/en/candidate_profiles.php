<?php

declare(strict_types=1);

return [
    'navigation' => 'Profiles',
    'model' => [
        'label' => 'Profile',
        'plural' => 'Profiles',
    ],
    'steps' => [
        'role' => 'Role type',
        'role_description' => 'A profile is a presentation of your facts for one type of role.',
        'presentation' => 'Presentation',
        'presentation_description' => 'Headline and summary that orient this profile.',
        'highlights' => 'Highlights',
        'highlights_description' => 'Choose and order the experiences, stories and projects to highlight.',
    ],
    'fields' => [
        'name' => 'Profile name',
        'role_family' => 'Role family',
        'default_language' => 'Default language',
        'is_default' => 'Default profile',
        'color' => 'Colour',
        'icon' => 'Icon',
        'headline' => 'Headline',
        'summary' => 'Summary',
        'experiences' => 'Highlighted experiences',
        'stories' => 'Highlighted stories',
        'projects' => 'Highlighted projects',
        'targets' => 'Targets',
        'archived' => 'Archived',
    ],
    'placeholders' => [
        'name' => 'SRE, Platform Engineer, Linux Engineer…',
    ],
    'helpers' => [
        'is_default' => 'Used when there is no active profile.',
    ],
    'default_yes' => 'Yes',
    'default_no' => 'No',
    'languages' => [
        'es' => 'Spanish',
        'en' => 'English',
    ],
    'actions' => [
        'edit' => 'Edit',
        'duplicate' => 'Duplicate profile',
    ],
    'notifications' => [
        'duplicated' => 'Profile duplicated: :name.',
    ],
];
