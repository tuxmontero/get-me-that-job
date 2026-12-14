# Cambio — Múltiples perfiles, objetivos y modo foco

Estado: **aplicado sobre Fase 4**.

## Implementado ahora

- Migración nueva `2026_12_14_100900_multi_profile_work_context.php` con migración de datos:
  - perfil existente → `is_default=true`, nombre y familia de rol;
  - objetivos existentes → `candidate_profile_id`;
  - `profile_experiences.candidate_profile_id` → `user_id`;
  - `users.weekly_hours_available`, `users.active_profile_id`, `users.active_target_id`;
  - pivotes de presentación, tareas compartidas, veredictos por objetivo y etiquetas de compromisos/objetivos semanales.
- `candidate_profiles` admite N perfiles por usuario; resource **Perfiles** con wizard, destacados y duplicado.
- `WorkContext` scoped por request + selector de dos niveles en la topbar.
- `Targets` filtra por perfil/objetivo activo.
- `WeeklyHoursAllocator` + página **Reparto de horas**.
- `prep_task_target` y relaciones para tareas compartidas; la generación automática queda para Fase 7.
- `CapacityPlanner::forTarget()` usa la asignación del objetivo.
- Traducciones ES/EN.

## Diferido a fases futuras (documentado en `docs/PROMPT.md`, Anexo C)

- Fase 7: planner de tareas compartidas, día/semana únicos con desglose por objetivo, revisión semanal del reparto.
- Fase 8B: exámenes ligados a objetivo/generales.
- Fase 9: `MaterialsWriter` basado en perfil del objetivo.
- Fase 10: dashboard global/perfil/foco.
- Fase 11: notificaciones etiquetadas y agrupadas, urgencias.

## Tests añadidos

- `WorkContextTest`: perfiles, foco, persistencia y autorización.
- `SharedFactsTest`: experiencia única compartida y N perfiles/objetivos.
- `WeeklyHoursAllocatorTest`: sobreasignación, bloqueo, liberación al pausar y sugerencia.
- `SharedPrepTaskTest`: una tarea visible y completada desde dos objetivos.
- `CandidateProfileResourceTest`: alta de perfil con destacados y duplicado.
- `HoursAllocationPageTest`: guardado válido y bloqueo de sobreasignación.