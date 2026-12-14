# Fase 1 — Infraestructura Docker, esqueleto e idiomas

Estado: **cerrada**.

## Criterios de aceptación

- [x] `cp .env.example .env && docker compose up -d` deja login en `http://localhost:8091`.
- [x] Reinicios idempotentes: el administrador se crea una vez y la `APP_KEY` se conserva.
- [x] `docker volume ls` no muestra volúmenes del proyecto; `make verify-no-volumes` lo comprueba.
- [x] `down` + `up` conserva los datos; borrar `./data/` y volver a levantar reinstala limpio.
- [x] Los archivos de `./data/storage` pertenecen a `PUID:PGID`.
- [x] Pest, Pint y Larastan nivel 6 en verde.
- [x] Cambio ES ↔ EN en login y menú de usuario, persistido en `users.locale`.
- [x] Versiones: PHP 8.4.28, Composer 2.11.3, Laravel 13.46.0, Filament 5.12.6.

## Decisiones

- PostgreSQL usa `pgvector/pgvector:pg17`; la extensión está disponible (1.0.0) aunque no se activa hasta la fase que la necesite.
- El código no se monta desde el host: imagen inmutable y `make up` reconstruye. Evita mezclar `vendor/` del host.
- `init` ajusta propietarios en cada arranque. PostgreSQL necesita `999:999`; Redis `999:1000`; la app `PUID:PGID`.
- `data/postgres` no puede contener `.gitkeep` porque `initdb` rechaza directorios no vacíos. `init` lo elimina si aparece; el directorio lo crea Docker/init.
- Los tests usan SQLite en memoria y no dependen de servicios externos (Redis se mockea en el test de health).
- Se publican solo las traducciones de Filament `es`/`en` en `lang/vendor`; un test exige paridad de claves.

## Deuda técnica conocida

- No hay `src` bind mount para desarrollo en caliente: cada cambio exige `make up` (decisión deliberada).
- El scheduler no tiene aún tareas de dominio (llegan en la Fase 7/11).
- Mailpit está disponible con el perfil `dev`; el correo real se configura en la Fase 11.
- Falta CI (Fase 11), aunque `make test`, `make pint` y `make stan` ya cubren la calidad local.