# Arquitectura (Fase 1)

## Servicios

| Servicio | Imagen | Función |
|---|---|---|
| `init` | `alpine:3.21` | Crea `./data/`, ajusta propietarios y arranca una sola vez |
| `app` | build `docker/php` | PHP-FPM, migraciones y alta del administrador |
| `web` | build target `web` | Nginx en `${APP_PORT:-8091}` |
| `db` | `pgvector/pgvector:pg17` | PostgreSQL 17 + pgvector |
| `redis` | `redis:7-alpine` | Cache, sesiones y colas |
| `worker` | misma imagen que `app` | Cola `ai,default` |
| `scheduler` | misma imagen que `app` | `schedule:work` |
| `test` (perfil) | build con `INSTALL_DEV=true` | Pest, Pint y Larastan |
| `srs-tools` (perfil `optimizer`) | Python + PyTorch CPU | Optimizador FSRS y genanki |
| `mailpit` (perfil `dev`) | `axllent/mailpit` | Correo local |

## Persistencia

Regla dura: **no hay volúmenes de Docker**. `docker-compose.yml` no tiene una sección `volumes:` de nivel superior; todos los montajes son bind mounts relativos:

- `./data/postgres` → `/var/lib/postgresql/data` (uid/gid 999, modo 0700)
- `./data/redis` → `/data` (uid 999, gid 1000)
- `./data/storage` → `storage/app` (PUID/PGID)
- `./data/logs` → `storage/logs` (PUID/PGID)
- `./data/logs/nginx` → `/var/log/nginx`
- `./data/questions-sources` → descargas de fuentes de preguntas
- `./data/backups` → copias de seguridad (spatie/laravel-backup)
- `./data/srs` → intercambio con el perfil `optimizer`

PostgreSQL y Redis declaran `VOLUME` en sus imágenes; montar exactamente esas rutas evita volúmenes anónimos. `make verify-no-volumes` comprueba que no exista ningún volumen del proyecto.

`init` elimina `data/postgres/.gitkeep` antes de inicializar: `initdb` rechaza cualquier directorio no vacío, incluido un archivo oculto.

## SELinux

Si el host usa SELinux, añade `:z` a cada bind mount de `docker-compose.yml`, por ejemplo:

```yaml
- ./data/postgres:/var/lib/postgresql/data:z
```

Mantén el sufijo también en `:ro` (`...:ro,z`).

## Clave de aplicación

La `APP_KEY` se genera en el primer arranque y se guarda en `./data/storage/.app-key`. El entrypoint la exporta y la escribe en el `.env` del contenedor. Sin esa clave no se pueden descifrar los datos cifrados (incluida la futura API key de OpenRouter), así que forma parte del backup.

## Idiomas

`config/app.php` declara `supported_locales` (`es`, `en`). `SetLocale` resuelve primero `users.locale`, después la sesión. `LocaleController` valida el locale contra esa lista, actualiza el usuario y guarda la sesión. El panel incluye el selector en el login y en el menú de usuario. Las traducciones de Filament se publican en `lang/vendor` solo para `es` y `en`, y un test exige paridad de claves entre ambos idiomas.

## Decisiones

- Los assets se compilan en una etapa Node y se copian a la imagen final; no se sirve Vite en producción.
- El código no se monta desde el host: la imagen es inmutable y `make up` reconstruye. Esto evita mezclar `vendor/` del host con el contenedor.
- Los tests usan SQLite en memoria y un gateway de IA falso (a partir de la Fase 4), nunca la API real.
- Laravel Boost no se instala: es una herramienta de desarrollo opcional y el proyecto evita dependencias no justificadas.

## Dominio (Fase 2)

- **Perfil y skills**: `candidate_profiles`, `candidate_cvs`, `profile_experiences`, `skills`, `user_skills`, historial de niveles.
- **Objetivos**: `targets`, investigación con fuentes, requisitos, brechas, planes versionados, fases, tareas, recursos y proyectos de portfolio.
- **Entrevistas y candidatura**: historias STAR, banco de preguntas de entrevista, intentos, simulacros, aplicaciones, rondas y materiales.
- **Exámenes**: temas, fuentes, banco, anotaciones, sesiones, respuestas, dominio por tema, tarjetas de repaso y reportes.
- **Evaluación**: `success_criteria` polimórfico con evidencia y revisiones; bitácora, compromisos diarios, objetivos semanales, revisiones y compuertas.
- **IA**: `ai_settings` y `ai_runs` preparados para la Fase 4.

Los servicios de dominio viven en `src/app/Services` y no dependen de Filament ni de HTTP. Las fórmulas y umbrales están en `src/config/gmtj.php` y se prueban en `src/tests/Feature`.


## Interfaz de Fase 3

- El panel incluye **Mi perfil**, **Objetivos** y **Habilidades**; el objetivo activo se elige en la topbar.
- El perfil y el objetivo se crean con wizards de Filament 5. El CV se sube a `data/storage/private/cvs` y se versiona por perfil.
- `CvTextExtractor` soporta Markdown/TXT, DOCX (ZipArchive) y PDF (`pdftotext`).
- `gmtj:taxonomy:sync` importa las skills de las plantillas YAML sin borrar las del usuario.
- La página del objetivo usa pestañas Alpine con estados vacíos explícitos para las fases aún no construidas.


## Capa de IA (Fase 4)

- `LlmGateway` abstrae OpenRouter. `OpenRouterGateway` implementa Chat Completions, catálogo de modelos y consulta de clave.
- `AiRunner` crea ejecuciones en `ai_runs`, aplica presupuesto y caché, valida la salida con JSON Schema y reintenta una vez con el error.
- Las ejecuciones se encolan en la cola `ai`; el worker del compose ya consume `ai,default`.
- El coste sale de `usage.cost`; si no existe, se estima con `/api/v1/models`.
- La búsqueda web usa `openrouter:web_search` (server tool), no el plugin obsoleto.
- `provider.data_collection=deny` y, opcionalmente, `zdr=true`.
- Las sugerencias del CV se revisan en `ProfileSuggestions`; nunca se aplican solas.


## Múltiples perfiles y contexto de trabajo

- Los hechos viven en el usuario: experiencias, skills, historias, proyectos, exámenes, dominio, tarjetas y contactos.
- `candidate_profiles` es una presentación por tipo de rol. Los pivotes `candidate_profile_experience`, `candidate_profile_story` y `candidate_profile_portfolio_project` guardan orden y destacado.
- Cada `target` cuelga de un perfil (`candidate_profile_id`).
- `users.active_profile_id` y `users.active_target_id` guardan el contexto. `WorkContext` es scoped por request y expone `targetsQuery()`, `applyTargetScope()` y `relevantSkillIds()`.
- La topbar ofrece dos niveles: todos los perfiles → perfil → todos sus objetivos / objetivo. No se usa multi-tenancy de Filament.
- `WeeklyHoursAllocator` valida la suma de `weekly_hours_allocation` contra `users.weekly_hours_available`; los estados `on_hold`, `rejected`, `withdrawn` y `accepted` liberan horas.
- `prep_task_target` permite una tarea compartida con `hours_shared`; el planificador de la Fase 7 la generará y el avance se refleja en todos los objetivos.


## Banco de preguntas y FSRS (Fase 8B)

- `ReviewCard` es polimórfico: `reviewable_type`/`reviewable_id` apuntan a `BankQuestion` (y en 8C a `Flashcard`).
- `FsrsScheduler` es puro: recibe estado, calificación y fecha; devuelve estado, estabilidad, dificultad y vencimiento. `CardReviewService` persiste el cambio y `review_logs` inmutable.
- `ExamTaxonomySynchronizer` crea temas de examen desde las skills.
- El banco semilla se compone de preguntas originales bilingües y de la fuente Unlicense de chassing; las fuentes con licencias restrictivas se registran pero no se incluyen.
- La importación se hace con vista previa y protección SSRF; los pools de terceros quedan no redistribuibles.
- `Study` y `TakeExam` son páginas Livewire; todas las tablas y textos están en ES/EN.
