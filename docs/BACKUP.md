# Backups y restauración

## Backup automático (spatie/laravel-backup)

`spatie/laravel-backup` está configurado con:

- disco `backups` → bind mount `./data/backups` (`BACKUP_PATH=/var/www/backups`);
- base de datos PostgreSQL + `storage/app` (CVs, evidencias, exportaciones y `APP_KEY`);
- retención por defecto: 7 días completos, 16 diarios, 8 semanales, 4 mensuales y 2 anuales;
- programación diaria a las 03:30 y limpieza semanal.

```bash
make backup        # crea zip en ./data/backups/gmtj/YYYY-MM-DD-HH-MM-SS.zip
make backup-list
make backup-clean
```

El zip contiene `db-dumps/postgresql-gmtj.sql` y los archivos de `storage/app`.

## Restaurar en esta instancia

1. Detén la app: `make down`.
2. Copia el zip a `./data/backups/gmtj/`.
3. Arranca de nuevo: `make up`.
4. Ejecuta:
   ```bash
   docker compose exec app php artisan backup:restore --disk=backups
   ```
5. Elige el backup y confirma la restauración de la base de datos.
6. Si el backup incluye archivos, el comando indicará cómo restaurarlos.

Alternativa SQL directa (solo base de datos):

```bash
ZIP=data/backups/gmtj/2026-12-14-14-33-12.zip
unzip -p "$ZIP" db-dumps/postgresql-gmtj.sql > /tmp/gmtj.sql
docker compose exec -T db psql -U gmtj -d gmtj < /tmp/gmtj.sql
```

Procedimiento probado con 1 usuario, 1 objetivo y 253 preguntas restauradas en una base temporal `gmtj_restore_test`. Además se arrancó un contenedor efímero de la app contra esa base restaurada y devolvió los mismos totales, verificando que la instancia restaurada es utilizable.

## Restaurar en otra instancia

1. Instala la app con la **misma `APP_KEY`** (o restaura `storage/app/.app-key`).
2. Copia el zip dentro de su `./data/backups/gmtj/`.
3. Ejecuta `php artisan backup:restore --disk=backups`.
4. Verifica login, objetivos y archivos.

Sin la `APP_KEY` original, la clave de OpenRouter y los secretos MFA del backup no se pueden descifrar; el resto de datos sigue siendo legible.

## Backup en frío

Para una copia completa y consistente sin depender de la app:

```bash
docker compose down
rsync -a --delete ./data/ ./backups-offsite/data-$(date +%F)/
# o: restic backup ./data
docker compose up -d
```

No copies `./data/` con PostgreSQL en marcha si buscas consistencia perfecta: el backup en caliente de spatie ya hace el dump lógico.

## Comprobaciones

```bash
make verify-no-volumes
make backup-list
```