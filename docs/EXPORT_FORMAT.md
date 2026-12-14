# Formatos de exportación

La app exporta dos documentos JSON:

1. **Backup de objetivo** (`schema_version: "1.0"`): portabilidad completa entre instalaciones de Get Me That Job.
2. **Puente a First 90** (`schema_version: "1.0"`): contrato para importar el contexto del puesto en First 90.

Ambos usan UTF-8 y JSON sin compresión. La app genera los archivos desde **Portabilidad** o desde la acción correspondiente del objetivo.

## 1. Backup de objetivo

Exportado por `App\Services\Portability\TargetExporter` e importado por `TargetImporter`.

```json
{
  "schema_version": "1.0",
  "exported_at": "2026-12-14T14:00:00+00:00",
  "target": {
    "company_name": "Northwind Reliability",
    "role_title": "Senior Site Reliability Engineer",
    "role_family": "sre",
    "work_mode": "hybrid",
    "job_description": "...",
    "process_language": "en",
    "status": "preparing",
    "target_ready_date": "2027-01-20",
    "retrospective": null
  },
  "requirements": [
    {
      "description": "Kubernetes en producción",
      "type": "must_have",
      "origin": "job_description",
      "target_level": 3,
      "current_level": 1,
      "weight": 2.0,
      "status": "accepted",
      "skill_slug": "kubernetes",
      "exam_topic_slugs": ["kubernetes"]
    }
  ],
  "research": [
    {
      "kind": "company",
      "summary": "...",
      "status": "reviewed",
      "findings": [
        {
          "statement": "...",
          "confidence": "high",
          "user_verdict": "confirmed",
          "sources": [{"url": "https://example.com", "title": "Engineering blog"}]
        }
      ]
    }
  ],
  "plan": {
    "version": 1,
    "status": "committed",
    "weekly_hours": 10,
    "phases": [
      {
        "name": "Fundamentos",
        "order": 1,
        "tasks": [
          {"title": "Curso de Kubernetes", "type": "learn", "status": "in_progress", "estimated_hours": 6}
        ]
      }
    ]
  },
  "applications": [
    {
      "status": "applied",
      "applied_on": "2026-12-01",
      "rounds": [
        {"round_type": "technical", "scheduled_at": "2026-12-10T10:00:00+00:00", "interviewers": [{"name": "Ana", "role": "Staff SRE"}], "debrief": {"notes": "..."}, "outcome": "advanced"}
      ]
    }
  ],
  "materials": [
    {"type": "cv", "language": "en", "content": "...", "version": 1, "keyword_coverage": {"percent": 72.5}}
  ],
  "contacts": [
    {"name": "Maya Chen", "company": "Northwind", "position": "Platform lead", "relationship": "Referral", "next_action": "Send thank-you"}
  ]
}
```

### Reglas de importación

- Crea un objetivo **nuevo** para el usuario actual; nunca reutiliza IDs del archivo.
- El perfil se resuelve al perfil por defecto del usuario; si no existe, se crea uno básico.
- `skill_slug` y `exam_topic_slugs` se resuelven contra la taxonomía existente; si no existen, se ignoran sin inventar entidades.
- Después de importar se recalcula el estado de brechas con `GapCalculator`.
- Los `id` y referencias a `ai_runs` no se exportan.

## 2. Puente a First 90

Esquema formal: [`docs/first90-export.schema.json`](first90-export.schema.json). Se valida en tests con `JsonSchemaValidator`.

```json
{
  "schema_version": "1.0",
  "generated_at": "2026-12-14T14:00:00+00:00",
  "person": {"name": "Jane Doe", "target_role": "Senior SRE", "company": "Northwind Reliability"},
  "company": {
    "name": "Northwind Reliability",
    "website": "https://northwind.example",
    "confirmed_research": [
      {"statement": "Public quarterly postmortems", "confidence": "high", "sources": ["https://northwind.example/blog"]}
    ]
  },
  "stakeholders": [
    {"name": "Maya Chen", "role": "Platform lead", "relationship": "Referral", "source": "contact"},
    {"name": "Ravi Patel", "role": "Engineering manager", "relationship": "interviewer", "source": "interview"}
  ],
  "role_expectations": [
    {"round": "hiring_manager", "outcome": "advanced", "notes": "Owns SLOs and on-call."}
  ],
  "learning_goals": [
    {"title": "Kubernetes en producción", "why": "Production Kubernetes experience.", "current_level": 1, "target_level": 3, "strategy": "learn", "estimated_hours": 12}
  ],
  "stack": [
    {"name": "Kubernetes", "category": "tool", "level": 1}
  ],
  "interview_context": [
    {"round": "hiring_manager", "scheduled_at": "2026-12-10T10:00:00+00:00", "interviewers": [{"name": "Ravi Patel", "role": "Engineering manager"}], "outcome": "advanced", "debrief": {"notes": "Owns SLOs and on-call."}}
  ]
}
```

### Contrato First 90

| Campo | Uso en First 90 |
|---|---|
| `company.confirmed_research` | Contexto verificado de la empresa, solo hallazgos confirmados por el usuario. |
| `stakeholders` | Personas conocidas del proceso como stakeholders iniciales. |
| `role_expectations` | Lo que se dijo en entrevistas sobre expectativas del rol. |
| `learning_goals` | Brechas pendientes como preguntas y metas de aprendizaje propuestas. |
| `stack` | Stack detectado como áreas de diagnóstico. |
| `interview_context` | Rondas, entrevistadores y debrief para la conversación de expectativas. |

El export no incluye datos inventados: solo investigación confirmada, contactos registrados, entrevistadores públicos, brechas del objetivo y requisitos con skill enlazada.
