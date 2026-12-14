<?php

declare(strict_types=1);

return [
    'title' => 'Materiales de candidatura',
    'heading' => 'Materiales de candidatura',
    'subheading' => 'CV adaptado, cartas, pitch y emails construidos solo con datos de tu perfil.',
    'navigation' => 'Materiales',
    'generate' => 'Generar material',
    'generate_description' => 'El CV se construye exclusivamente desde el perfil; la cobertura mide los requisitos reales de la oferta.',
    'fields' => [
        'target' => 'Objetivo',
        'choose' => 'Elige un objetivo',
        'type' => 'Tipo',
        'language' => 'Idioma',
    ],
    'actions' => [
        'generate' => 'Generar',
        'markdown' => 'Descargar Markdown',
        'view' => 'Ver',
        'pdf' => 'Descargar PDF',
    ],
    'preview' => 'Vista previa',
    'history' => 'Versiones guardadas',
    'empty' => 'Aún no hay materiales para este objetivo.',
    'notifications' => [
        'generated' => 'Material generado (versión :version).',
    ],
    'errors' => [
        'no_target' => 'Elige un objetivo primero.',
    ],
    'coverage' => [
        'weighted' => 'Cobertura ponderada',
        'requirements' => 'Requisitos cubiertos',
        'must_have' => 'Imprescindibles cubiertos',
        'missing' => 'Requisitos ausentes',
        'gap' => 'Es una brecha: no lo inventes.',
        'add_if_true' => '¿Lo tienes de verdad? Añádelo al perfil y vuelve a generar.',
    ],
    'diff' => [
        'added' => 'líneas añadidas',
        'removed' => 'líneas ausentes respecto al CV base',
    ],
    'cv' => [
        'summary' => 'Resumen',
        'experience' => 'Experiencia',
        'role' => 'Puesto',
        'tech' => 'Tecnologías: :list',
        'skills' => 'Habilidades',
    ],
    'cover' => [
        'greeting' => 'Estimado equipo de selección:',
        'opening' => 'Me interesa el puesto de :role en :company.',
        'evidence' => 'Experiencia relevante:',
        'requirements' => 'Requisitos que puedo evidenciar:',
        'closing' => 'Quedo a disposición para ampliar cualquier detalle. Gracias por su tiempo.',
    ],
    'linkedin' => [
        'skills' => 'Tecnologías: :list',
        'target' => 'Ahora busco aportar en un puesto de :role en :company.',
    ],
    'pitch' => [
        'intro' => 'Soy :role, con :years años de experiencia, y me interesa el puesto de :target en :company.',
        'experience' => 'En :company como :role: :achievement',
        'close' => 'Busco aplicar esa experiencia a los retos del equipo.',
    ],
    'email' => [
        'subject' => 'Candidatura: :role — :company',
        'greeting' => 'Hola:',
        'body' => 'Adjunto mi candidatura para el puesto de :role en :company. Mi experiencia y motivación encajan con lo que pedís; quedo a disposición para cualquier entrevista.',
        'closing' => 'Gracias y saludos,',
    ],
    'follow_up' => [
        'subject' => 'Seguimiento de mi candidatura: :role',
        'body' => 'Escribo para retomar mi candidatura al puesto de :role en :company, enviada el :date. Sigo interesado y estaré encantado de ampliar cualquier información.',
    ],
    'thank_you' => [
        'subject' => 'Gracias por la entrevista — :company',
        'body' => 'Gracias por el tiempo de hoy en el proceso de :role en :company. La conversación reforzó mi interés y quedo a disposición para los siguientes pasos.',
    ],
];
