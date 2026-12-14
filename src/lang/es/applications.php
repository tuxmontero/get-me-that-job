<?php

declare(strict_types=1);

return [
    'navigation' => 'Candidaturas',
    'model' => ['label' => 'Candidatura', 'plural' => 'Candidaturas'],
    'fields' => [
        'target' => 'Objetivo',
        'status' => 'Estado',
        'applied_on' => 'Fecha de solicitud',
        'channel' => 'Canal',
        'cv' => 'Versión de CV',
        'cover_letter' => 'Carta de presentación',
        'follow_up_sent_on' => 'Seguimiento enviado',
        'rounds' => 'Rondas',
        'round_type' => 'Tipo de ronda',
        'scheduled_at' => 'Fecha y hora',
        'outcome' => 'Resultado',
        'interviewers' => 'Entrevistadores',
        'interviewer_name' => 'Nombre público',
        'interviewer_role' => 'Cargo público',
        'prep_checklist' => 'Checklist de preparación',
        'debrief' => 'Debrief',
        'company' => 'Empresa',
        'role' => 'Puesto',
    ],
    'actions' => [
        'open_pipeline' => 'Abrir pipeline',
    ],
    'notifications' => [
        'moved' => 'Candidatura movida a :status.',
        'follow_up_sent' => 'Seguimiento marcado como enviado.',
    ],
    'pipeline' => [
        'title' => 'Pipeline',
        'heading' => 'Pipeline de candidaturas',
        'subheading' => 'Tablero kanban por estado, rondas y recordatorios de seguimiento.',
        'navigation' => 'Pipeline',
        'total' => 'Candidaturas',
        'active' => 'Activas',
        'interviews' => 'Con entrevistas',
        'follow_ups' => 'Seguimientos sugeridos',
        'follow_ups_description' => 'Han pasado los días configurados sin respuesta; revisa el email antes de enviarlo.',
        'days' => ':days días',
        'rounds' => ':count rondas',
        'mark_sent' => 'Marcar enviado',
    ],
];
