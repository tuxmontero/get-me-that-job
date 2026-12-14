# Get Me That Job

**De la oferta al puesto, con evidencia.**

Get Me That Job es una aplicación self-hosted, bilingüe (ES/EN) y asistida por IA que parte de una oferta de trabajo concreta y construye una ruta de preparación medible hasta conseguir el puesto. No es un curso, ni un gestor de tareas, ni un generador de currículums: es un sistema que mide la distancia entre tu perfil real y lo que pide el puesto, propone cómo cerrarla y exige evidencia para dar cada paso por cumplido.

El dominio principal son roles **SRE, Linux Engineer, Platform Engineer, DevOps, Kubernetes y Cloud**, pero la arquitectura es agnóstica al rol: las tecnologías, temas y habilidades se descubren y se guardan en base de datos, no en listas cerradas de código.

## Por qué existe

- La descripción de una oferta no cuenta el stack real, los requisitos implícitos, la cultura ni el proceso de selección. Eso se investiga, con fuentes.
- "Estudiar Kubernetes" no es un objetivo verificable. "Desplegar un clúster k3d con una app, Prometheus y una alerta que se dispare, y publicar el repo" sí lo es.
- La actividad no es progreso. El producto se organiza alrededor de **veredictos**: cumplido, parcial o no cumplido, con su desglose y su evidencia.
- La IA acelera la investigación, la práctica y el feedback, pero nunca inventa experiencia ni decide por el usuario. Todo lo generado entra como propuesta y el usuario lo acepta, edita o descarta.

## Principios de diseño

1. **Guiado, no rígido**: la IA propone; el usuario decide.
2. **Todo con fuentes**: cada hallazgo de investigación lleva enlace, fecha y confianza. Sin fuente se marca "no verificado".
3. **Medible**: cada brecha y cada tarea tiene un criterio de éxito verificable.
4. **Fricción mínima**: el ciclo diario se registra en menos de cinco minutos.
5. **Coste visible**: cada ejecución de IA registra tokens, modelo y coste, con presupuesto mensual y por objetivo.
6. **Privado y self-hosted**: los datos viven en tu servidor; a OpenRouter solo sale lo necesario y nunca lo marcado como privado.
7. **Sin volúmenes de Docker**: toda la persistencia son bind mounts dentro de `./data/`, visibles y copiables desde el host.

## Stack

- PHP 8.4, Laravel 13, Filament 5 (Livewire 4, Tailwind 4).
- PostgreSQL 17 con pgvector, Redis 7.
- Docker + Docker Compose. Pest 4, Laravel Pint, Larastan nivel 6.
- IA opcional con OpenRouter (la aplicación funciona sin clave).

## Arranque rápido

Requisitos: Docker y Docker Compose v2.

```bash
cp .env.example .env
make init
make up
```

Los tres pasos dejan la app lista en `http://localhost:8091`. `make init` crea `./data/` con los permisos correctos y `make up` construye y arranca los contenedores.

La aplicación queda en **http://localhost:8091**. El administrador inicial se crea a partir de `ADMIN_NAME`, `ADMIN_EMAIL` y `ADMIN_PASSWORD` del `.env`.

### Cambiar o resetear la contraseña del administrador

No hay página de cuenta en Filament; usa el comando `gmtj:password`. Pide la nueva contraseña dos veces de forma oculta (mínimo 8 caracteres):

```bash
docker compose exec app php artisan gmtj:password admin@gmtj.local
```

Si tu terminal no es interactiva, pásala como opción (queda en el historial de shell; usa el prompt cuando puedas):

```bash
docker compose exec app php artisan gmtj:password admin@gmtj.local --password='NuevaPassword-2026!'
```

El comando solo actualiza un usuario existente; no crea cuentas. Tras cambiarla puedes vaciar `ADMIN_PASSWORD` en `.env` (el arranque no la necesita si el admin ya existe) y borrar la variable si no quieres dejarla en claro. `make fresh` es destructivo y no es necesario para rotar la contraseña.

El primer arranque crea la estructura de `./data/`, inicializa PostgreSQL y Redis, migra la base de datos y genera una `APP_KEY` que se conserva en `./data/storage/.app-key`.

### Sin IA

No configures `OPENROUTER_API_KEY`: el login, el perfil, el alta de objetivos y todo el trabajo manual funcionan igual. Las acciones de IA aparecerán deshabilitadas con una explicación.

### Con IA

Introduce la clave en Ajustes → IA (se guarda cifrada) o define `OPENROUTER_API_KEY` en el entorno. La clave nunca se muestra completa ni se escribe en logs.

**Costes**: el presupuesto mensual por defecto es configurable (`AI_MONTHLY_BUDGET_USD`, por defecto 10 USD) y cada ejecución registra modelo, tokens y coste. El catálogo usa los precios publicados por OpenRouter; los modelos gratuitos o `openrouter/auto` pueden variar. Sin clave no hay ningún coste de IA.

### Notificaciones

Las notificaciones de Filament se guardan siempre en la app. En **Notificaciones** puedes activar email SMTP, ntfy (topic) y webhook. El scheduler cierra periodos y envía recordatorios cada hora; `make artisan ARGS='gmtj:notify:test 1'` envía una prueba.

### Actualizar

```bash
git pull
make up
```

Las migraciones nuevas se aplican al arrancar el contenedor `app`. No borres `./data/`: ahí viven base de datos, `APP_KEY`, CVs, evidencias y backups.

## Persistencia y backups

Todo vive en `./data/`:

| Directorio | Contenido |
|---|---|
| `data/postgres` | Clúster de PostgreSQL |
| `data/redis` | AOF de Redis |
| `data/storage` | CVs, evidencias, exportaciones y `APP_KEY` |
| `data/question-sources` | Descargas de fuentes de preguntas |
| `data/backups` | Copias de seguridad |
| `data/logs` | Logs de Laravel y Nginx |

No hay volúmenes de Docker. `docker compose down && docker compose up -d` conserva los datos; borrar `./data/` equivale a una instalación limpia.

```bash
make backup        # spatie/laravel-backup: DB + storage en ./data/backups
make backup-list   # lista backups
make backup-clean  # aplica la retención configurada
make backup-sql    # dump SQL comprimido alternativo
make restore FILE=data/backups/gmtj-YYYYmmdd-HHMMSS.sql.gz
```

Restauración desde un backup de spatie:

```bash
docker compose exec app php artisan backup:restore --disk=backups
```

El comando es interactivo y pide elegir el backup y la base de datos. Para otra instancia: copia el archivo a `./data/backups`, arranca la app con la misma `APP_KEY` y ejecuta el comando.

**Backup en frío**: `docker compose down`, copia o sincroniza `./data/` completo con `rsync` o `restic`, y vuelve a levantar con `make up`.

**APP_KEY**: los backups contienen la clave de OpenRouter cifrada. Sin la `APP_KEY` original no se puede descifrar; guárdala junto al backup en un lugar seguro. Procedimiento completo en [`docs/BACKUP.md`](docs/BACKUP.md).

En SELinux hay que añadir el sufijo `:z` a los bind mounts (documentado en `docs/ARCHITECTURE.md`).

## Comandos

```bash
make up        # construir y levantar
make down      # parar
make logs      # seguir logs
make shell     # shell en el contenedor app
make artisan ARGS='about'
make test      # Pest
make pint      # Laravel Pint
make stan      # Larastan nivel 6
make fresh     # migrar desde cero y sembrar (destructivo)
make backup
make backup-list
make restore FILE=data/backups/gmtj-YYYYmmdd-HHMMSS.sql.gz
make verify-no-volumes
make versions
```

## Idiomas

La UI está disponible en español e inglés desde la v1. El selector está en el login y en el menú de usuario; la elección se guarda en `users.locale` y se aplica mediante middleware. Ningún texto visible se escribe directamente en el código.

## Estado

Fase 1 completada: infraestructura Docker, Laravel 13 + Filament 5, login bilingüe y persistencia en bind mounts.

Fase 2 completada: modelo de dominio, motor de veredictos, análisis de brechas, índice de preparación, planificador de capacidad, servicios de exámenes y plantillas YAML.

Fase 3 completada: perfil guiado, CV versionado con extracción de texto, habilidades con alias y anclas, alta de objetivos, página del objetivo con pestañas y selector de objetivo activo.

Fase 4 completada: capa de IA con OpenRouter, ajustes y clave cifrada, catálogo de modelos, presupuesto, colas, caché, privacidad, uso/coste y `ProfileParser` con sugerencias revisables.

Cambio transversal aplicado: múltiples perfiles por usuario, hechos compartidos, contexto de trabajo perfil+objetivo, selector de dos niveles, modo foco, reparto de horas y esquema de tareas compartidas. El detalle y lo diferido por fase están en `docs/PROMPT.md` (Anexo C) y `docs/phases/change-multi-profile.md`.

Fase 8B completada: banco FSRS-6, tarjetas de preguntas, exámenes fijos/adaptativos, estudio con repaso, corrección de abiertas con IA, importación segura y semillas.

Fase 8C completada: tarjetas didácticas y mazos, FSRS-6 validado con vectores py-fsrs, estudio con teclado y deshacer, importación Anki/TSV/JSON/YAML, exportación TSV, estadísticas de memoria, criterio `srs`, parámetros optimizados y perfil `srs-tools`.

Fase 9 completada: materiales de candidatura con CV adaptado y guard de hechos, cobertura de requisitos, Markdown/PDF, pipeline kanban con rondas y recordatorios, contactos de networking y cierre con retrospectiva.

Fase 10 completada: dashboard con 13 indicadores y comparativa multiobjetivo, reportes ES/EN en Markdown/PDF, backup/importación JSON de objetivos y puente validado a First 90.

Fase 11 completada: cierre automático de periodos, recordatorios con base de datos/email/ntfy/webhook, backups spatie, MFA TOTP, cabeceras y reverse proxy documentados, CI y documentación operativa.