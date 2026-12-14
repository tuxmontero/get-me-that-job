# Fase 3 — Perfil del candidato y alta del objetivo

Estado: **cerrada**.

## Criterios de aceptación

- [x] Crear perfil y objetivo completos sin IA; todas las acciones funcionan sin OpenRouter.
- [x] El CV se guarda versionado en `data/storage/private/cvs` y su texto queda disponible.
- [x] Perfil guiado por pasos: datos, experiencias, enlaces e idiomas, disponibilidad y CV.
- [x] Habilidades con buscador por nombre/slug/alias, nivel 0–4 con anclas y evidencia.
- [x] Wizard de objetivo en seis pasos, con plantilla y petición de investigación.
- [x] Página de objetivo con pestañas Resumen, Investigación, Requisitos, Ruta, Entrevistas, Candidatura e Historial.
- [x] Varios objetivos con selector de objetivo activo en la topbar y sesión scoped por usuario.
- [x] Todo en ES/EN; parity test de traducciones en verde.
- [x] **83 tests, 300 aserciones**; Pint limpio y Larastan nivel 6 sin errores.

## Implementación

- `App\Filament\Pages\Profile`: wizard de perfil y versionado de CV.
- `App\Filament\Resources\UserSkills\UserSkillResource`: CRUD de habilidades scoped al usuario.
- `App\Filament\Pages\CreateTarget`: wizard de alta de objetivo.
- `App\Filament\Pages\Targets`: listado de objetivos con tarjetas.
- `App\Filament\Pages\ViewTarget`: página de objetivo con pestañas y acciones de edición/estado.
- `App\Support\ActiveTarget`: objetivo activo en sesión, con validación de propiedad.
- `App\Services\Cv\CvTextExtractor`: MD/TXT, DOCX y PDF (`pdftotext`).
- `App\Services\Skills\SkillSearch`: búsqueda por nombre, slug y alias JSON.
- `App\Services\Skills\TaxonomySynchronizer` y `gmtj:taxonomy:sync`: importa skills de las plantillas de forma idempotente.

## Decisiones

- El CV se guarda en el disco `local` de Laravel, que vive en `storage/app` y por tanto en `./data/storage/private/cvs`.
- No se crea un frontend aparte: todo son páginas y un recurso de Filament 5.
- El objetivo activo se guarda en sesión (`active_target_id`) y cada consulta valida el propietario.
- El wizard no lanza investigación todavía: registra `research_requested` y la Fase 5 la ejecutará.
- Las pestañas de investigación, requisitos, ruta, entrevistas y candidatura muestran estados vacíos honestos hasta que existan sus fases.
- `gmtj:taxonomy:sync` solo crea/actualiza; no borra skills creadas por el usuario.

## Deuda técnica

- La edición del objetivo es un modal parcial; falta una página de edición completa.
- El CV no tiene todavía descarga, borrado ni previsualización en la UI.
- La extracción PDF depende de `pdftotext`; el test cubre MD y DOCX.
- Las pestañas posteriores siguen vacías hasta las fases 5–9.
- No hay tests de navegador reales; los tests Livewire renderizan las páginas y flujos.