<?php

declare(strict_types=1);

return [
    'default_subject' => 'Recordatorio de Get Me That Job',
    'open' => 'Abrir la app',
    'reminders' => [
        'commitments_missing' => [
            'title' => 'Define los compromisos de hoy',
            'body' => 'Aún no has definido compromisos para hoy en :company. Elige uno o dos con criterio verificable.',
        ],
        'criteria_without_evidence' => [
            'title' => 'Criterios sin evidencia',
            'body' => 'Tienes :count criterios pendientes de evidencia hoy. Adjunta la prueba antes del cierre.',
        ],
        'weekly_review' => [
            'title' => 'Revisión semanal pendiente',
            'body' => 'Es domingo: cierra la semana con veredicto, aprendizajes y los 3 objetivos de la próxima.',
        ],
        'application_deadline' => [
            'title' => 'La fecha límite se acerca',
            'body' => 'Quedan :days días para aplicar a :company. Revisa CV, carta y cobertura antes de enviar.',
        ],
        'interview_48h' => [
            'title' => 'Entrevista en menos de 48 horas',
            'body' => 'Tienes :round en :company el :when. Repasa el checklist y prepara preguntas.',
        ],
        'follow_up' => [
            'title' => 'Seguimiento pendiente',
            'body' => 'Han pasado :days días desde tu candidatura en :company. Revisa el email de seguimiento sugerido.',
        ],
        'ai_budget' => [
            'title' => 'Presupuesto de IA al 80 %',
            'body' => 'Has gastado :spent de :limit este mes. Ajusta el presupuesto o reduce las tareas de IA.',
        ],
    ],
];
