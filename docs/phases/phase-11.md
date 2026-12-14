# Fase 11 — Notificaciones, backups, seguridad y documentación

Estado: **cerrada**.

## Cierre automático de periodos

- `PeriodCloser` cierra días y semanas con `VerdictEngine`.
- Respeta **zona horaria del usuario**, hora de corte y **ventana de gracia** (`PERIOD_GRACE_HOURS`, 24 h por defecto).
- Es **idempotente**: no duplica `PeriodVerdict` ni reescribe uno existente.
- Comando `gmtj:periods:close` y programación horaria.

## Recordatorios

`ReminderService` cubre:

- compromisos del día sin definir;
- criterios sin evidencia X horas antes del cierre;
- revisión semanal pendiente;
- fecha límite de aplicación a ≤ 3 días;
- entrevista en 48 h;
- seguimiento pendiente;
- presupuesto de IA al 80 %.

Canales:

- **base de datos de Filament siempre**;
- email SMTP opcional;
- **ntfy** opcional;
- webhook opcional.

Los recordatorios se deduplican por usuario/día/clave durante 20 h. Se configuran en **Notificaciones** (zona horaria, email, topic ntfy, webhook) con botón de prueba. Comando: `gmtj:remind`; prueba: `gmtj:notify:test 1`.

## Backups

- `spatie/laravel-backup` con disco `backups` → `./data/backups` (bind mount).
- Incluye PostgreSQL y `storage/app`; retención configurable.
- `make backup`, `make backup-list`, `make backup-clean`, `make backup-sql`.
- Restauración documentada y **probada dos veces**: se restauró el dump en `gmtj_restore_test` y se arrancó un contenedor efímero contra esa base; devolvió 1 usuario, 1 objetivo y 253 preguntas.
- Documentación completa en `docs/BACKUP.md`, incluido backup en frío y el aviso de `APP_KEY`.

## Seguridad

- **MFA TOTP opcional** de Filament con códigos de recuperación; secreto y códigos cifrados en base de datos.
- Login con rate limiting de Filament (5 intentos/minuto).
- Cabeceras de seguridad existentes y `TRUSTED_PROXIES` configurable.
- Guía de Caddy, Traefik, Nginx Proxy Manager y Nginx manual en `docs/SECURITY.md`.
- Test de privacidad: `PrivacyFilter` elimina claves privadas y los prompts no contienen patrones de claves/emails.

## Calidad y CI

- **167 tests, 935 aserciones**.
- **Cobertura de `app/Services/Domain`: 83,5 %** (`make coverage`, pcov; mínimo 80 %).
- Pint y Larastan limpios.
- Workflow `.github/workflows/ci.yml`: PHP 8.4 + pcov, Node 24, tests, cobertura, Pint y Larastan, sin claves de IA reales (`OPENROUTER_API_KEY` vacío).
- Paridad ES/EN mantenida en UI, plantillas, prompts y notificaciones.

## Documentación

- `README.md`: instalación en tres comandos, IA/costes, actualización, backup/restore y comandos.
- `docs/USER_GUIDE.md`: del primer objetivo a la oferta.
- `docs/BACKUP.md`: backup caliente, restauración y backup en frío.
- `docs/SECURITY.md`: MFA, rate limiting, cabeceras, reverse proxy y `TRUSTED_PROXIES`.
- `docs/TEMPLATES.md`, `docs/PROMPTS.md`, `docs/QUESTION_IMPORT_FORMAT.md`, `docs/ARCHITECTURE.md`, `docs/EXPORT_FORMAT.md`.

## Limitaciones explícitas

- MFA es opcional; no se fuerza a todos los usuarios.
- El email depende de configurar SMTP real.
- ntfy se probó con HTTP fake en tests y con un envío real a `ntfy.sh`: el mensaje de prueba se recibió por la API de lectura y el topic temporal se retiró después.
- El workflow de CI está añadido y validado localmente con los mismos pasos, pero no se ejecutó en GitHub Actions desde este entorno.
- La cobertura se mide solo sobre `app/Services/Domain` (criterio de servicios de dominio), no sobre toda la app.