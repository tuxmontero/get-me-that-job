<?php

declare(strict_types=1);

return [
    'navigation' => 'Perfiles',
    'model' => [
        'label' => 'Perfil',
        'plural' => 'Perfiles',
    ],
    'steps' => [
        'role' => 'Tipo de rol',
        'role_description' => 'Un perfil es una presentación de tus hechos para un tipo de puesto.',
        'presentation' => 'Presentación',
        'presentation_description' => 'Titular y resumen que orientan este perfil.',
        'highlights' => 'Destacados',
        'highlights_description' => 'Elige y ordena las experiencias, historias y proyectos que quieres destacar.',
    ],
    'fields' => [
        'name' => 'Nombre del perfil',
        'role_family' => 'Familia de rol',
        'default_language' => 'Idioma por defecto',
        'is_default' => 'Perfil por defecto',
        'color' => 'Color',
        'icon' => 'Icono',
        'headline' => 'Titular',
        'summary' => 'Resumen',
        'experiences' => 'Experiencias destacadas',
        'stories' => 'Historias destacadas',
        'projects' => 'Proyectos destacados',
        'targets' => 'Objetivos',
        'archived' => 'Archivado',
    ],
    'placeholders' => [
        'name' => 'SRE, Platform Engineer, Linux Engineer…',
    ],
    'helpers' => [
        'is_default' => 'Se usará cuando no haya un perfil activo.',
    ],
    'default_yes' => 'Sí',
    'default_no' => 'No',
    'languages' => [
        'es' => 'Español',
        'en' => 'Inglés',
    ],
    'actions' => [
        'edit' => 'Editar',
        'duplicate' => 'Duplicar perfil',
    ],
    'notifications' => [
        'duplicated' => 'Perfil duplicado: :name.',
    ],
];
