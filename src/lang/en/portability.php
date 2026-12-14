<?php

declare(strict_types=1);

return [
    'title' => 'Portability',
    'heading' => 'Export and import targets',
    'subheading' => 'JSON backup and First 90 bridge, with no external services.',
    'navigation' => 'Portability',
    'fields' => ['target' => 'Target', 'choose' => 'Choose a target'],
    'export' => [
        'heading' => 'Export',
        'description' => 'The JSON includes target, requirements, research, plan, applications, materials and contacts.',
        'target' => 'Export target JSON',
        'first90' => 'Export to First 90',
    ],
    'import' => [
        'heading' => 'Import',
        'description' => 'Upload a JSON exported by this app. A new target is created for your user.',
        'action' => 'Import JSON',
    ],
    'docs' => [
        'heading' => 'Documented format',
        'description' => 'Schemas and contracts',
        'body' => 'The First 90 bridge schema lives in docs/first90-export.schema.json and the full format in docs/EXPORT_FORMAT.md.',
    ],
    'notifications' => ['imported' => 'Target :company imported.'],
    'errors' => [
        'no_target' => 'Choose a target first.',
        'import' => 'Could not import the JSON.',
        'invalid' => 'The JSON does not contain a valid target.',
    ],
];
