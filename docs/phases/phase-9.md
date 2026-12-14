# Fase 9 — Materiales de candidatura y seguimiento del proceso

Estado: **cerrada**.

## Implementado

### Materiales

- `MaterialsWriter` determinista en el idioma del proceso (`es`/`en`):
  - **CV adaptado** construido exclusivamente desde `CandidateProfile`, experiencias del perfil, logros, tecnologías, enlaces e idiomas;
  - reordena experiencias por afinidad con los requisitos del objetivo;
  - `CvFactGuard` bloquea números, emails, URLs y nombres propios que no existan en el perfil o en el objetivo;
  - **cobertura de requisitos** ponderada, % de requisitos y % de imprescindibles, con lista de ausentes y sugerencia honesta ("es una brecha" / "¿lo tienes de verdad?");
  - diff básico contra el CV base (texto extraído del CV subido o `cv_text`);
  - carta de presentación, resumen de LinkedIn, pitch de 60 s y email de candidatura;
  - emails de seguimiento y agradecimiento generados desde el objetivo/candidatura.
- Versionado por objetivo, tipo e idioma; no se sobrescriben versiones.
- Exportación **Markdown** y **PDF** (dompdf, DejaVu Sans para UTF-8).
- Página Filament **Materiales** con selección de objetivo, tipo e idioma, vista previa, cobertura, diff e historial.

### Pipeline

- Recurso de **candidaturas** con estado, fecha, canal, CV, carta, seguimiento y rondas.
- Rondas con tipo, fecha/hora, entrevistadores (solo nombre y cargo públicos), checklist, outcome, debrief y fecha de seguimiento.
- Página **Pipeline** tipo kanban por `ApplicationStatus`, con contadores y cambio de estado inline.
- `FollowUpAdvisor`: sugiere seguimiento tras N días sin respuesta (7 por defecto) o tras una entrevista (2 por defecto); genera el email y permite marcarlo como enviado.
- Contactos de networking con empresa, cargo, relación, última interacción, próxima acción y notas.

### Cierre del objetivo

- Acción **Cerrar con retrospectiva** en el objetivo: aceptado / rechazado / retirado, qué funcionó, qué falló, brechas y lecciones.
- Se guarda en `targets.retrospective` y `closed_at`.
- Las brechas se convierten en `ProfileSuggestion` de tipo `retrospective_gap` para alimentar el perfil y los próximos objetivos.

## Verificación

- `make test`: **153 tests**, 775 aserciones.
- `make pint` y `make stan`: limpios.
- BD viva migrada con `2026_12_14_101500_add_closure_and_networking_fields`.
- Páginas protegidas verificadas: `/pipeline`, `/applications`, `/applications/create`, `/contacts`, `/contacts/create`, `/materials`.
- `make verify-no-volumes`: sin volúmenes del proyecto.
- Tests nuevos: `MaterialsWriterTest` (hechos, guard, cobertura, versiones, otros materiales, PDF) y `PipelineTest` (kanban, rondas, recordatorios, cierre/retrospectiva).

## Limitaciones explícitas

- La redacción de materiales es determinista y auditable; no se pide a la IA que invente ni parafrasee hechos del perfil. La mejora editorial con IA queda para una iteración posterior.
- El diff del CV es por líneas, no un diff visual palabra a palabra.
- El kanban no soporta arrastrar y soltar; el estado se cambia con el selector de cada tarjeta.
- El PDF usa el estilo básico de dompdf (texto plano con encabezado), no un diseño editorial completo.
- Los recordatorios se muestran en la página Pipeline; las notificaciones programadas pertenecen a la Fase 11.
