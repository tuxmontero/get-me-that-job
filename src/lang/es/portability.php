<?php

declare(strict_types=1);

return [
    'title' => 'Portabilidad',
    'heading' => 'Exportar e importar objetivos',
    'subheading' => 'Backup en JSON y puente a First 90, sin servicios externos.',
    'navigation' => 'Portabilidad',
    'fields' => ['target' => 'Objetivo', 'choose' => 'Elige un objetivo'],
    'export' => [
        'heading' => 'Exportar',
        'description' => 'El JSON incluye objetivo, requisitos, investigación, plan, candidaturas, materiales y contactos.',
        'target' => 'Exportar objetivo JSON',
        'first90' => 'Exportar a First 90',
    ],
    'import' => [
        'heading' => 'Importar',
        'description' => 'Sube un JSON exportado por esta app. Se crea un objetivo nuevo para tu usuario.',
        'action' => 'Importar JSON',
    ],
    'docs' => [
        'heading' => 'Formato documentado',
        'description' => 'Esquemas y contratos',
        'body' => 'El esquema del puente First 90 está en docs/first90-export.schema.json y el formato completo en docs/EXPORT_FORMAT.md.',
    ],
    'notifications' => ['imported' => 'Objetivo :company importado.'],
    'errors' => [
        'no_target' => 'Elige un objetivo primero.',
        'import' => 'No se pudo importar el JSON.',
        'invalid' => 'El JSON no contiene un objetivo válido.',
    ],
];
