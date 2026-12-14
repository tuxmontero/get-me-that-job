SHELL := /bin/bash
COMPOSE := docker compose
TEST := $(COMPOSE) --profile test run --rm test
DATA_DIR := data

.PHONY: help init up down restart build logs shell artisan test pint stan coverage build-test fresh demo taxonomy backup backup-sql backup-list backup-clean restore verify-no-volumes versions optimize-srs

help:
	@echo "Get Me That Job - available commands"
	@echo "  make up       Build and start the stack (init, app, web, db, redis, worker, scheduler)"
	@echo "  make down     Stop the stack"
	@echo "  make logs     Follow container logs"
	@echo "  make shell    Shell inside the app container"
	@echo "  make artisan ARGS='about'"
	@echo "  make test     Run Pest inside the test container"
	@echo "  make pint     Run Laravel Pint"
	@echo "  make stan     Run Larastan"
	@echo "  make coverage Run tests with domain coverage (pcov)"
	@echo "  make fresh    Drop and recreate the database, then seed"
	@echo "  make demo     Add the demo profile, target, plan and verdicts"
	@echo "  make taxonomy Sync skills from the shipped templates"
	@echo "  make backup   Run spatie/laravel-backup into ./data/backups"
	@echo "  make backup-sql  Generate a gzip PostgreSQL dump"
	@echo "  make backup-list / backup-clean  Inspect or prune backups"
	@echo "  make restore FILE=...  Restore a gzip SQL dump"
	@echo "  make verify-no-volumes  Assert Docker created no project volumes"
	@echo "  make optimize-srs USER=email  Optimize FSRS parameters via the optimizer profile"

init:
	@mkdir -p $(DATA_DIR)/postgres $(DATA_DIR)/redis $(DATA_DIR)/storage $(DATA_DIR)/question-sources $(DATA_DIR)/backups $(DATA_DIR)/logs/nginx $(DATA_DIR)/srs
	$(COMPOSE) run --rm init

up:
	$(COMPOSE) up -d --build

down:
	$(COMPOSE) down

restart:
	$(COMPOSE) restart

build:
	$(COMPOSE) build

logs:
	$(COMPOSE) logs -f --tail=100

shell:
	$(COMPOSE) exec app sh

artisan:
	$(COMPOSE) exec app php artisan $(ARGS)

test: build-test
	$(TEST) php artisan test $(ARGS)

pint: build-test
	$(TEST) vendor/bin/pint $(ARGS)

stan: build-test
	$(TEST) vendor/bin/phpstan analyse --memory-limit=1G $(ARGS)

coverage: build-test
	$(TEST) php -d pcov.enabled=1 artisan test --coverage --min=80

optimize-srs:
	@test -n "$(USER)" || (echo "Usage: make optimize-srs USER=you@example.com" && exit 1)
	@mkdir -p $(DATA_DIR)/srs
	$(COMPOSE) exec app php artisan gmtj:srs:export "$(USER)"
	$(COMPOSE) --profile optimizer run --rm srs-tools
	$(COMPOSE) exec app php artisan gmtj:srs:import "$(USER)"

build-test:
	$(COMPOSE) --profile test build test

fresh:
	$(COMPOSE) exec app php artisan migrate:fresh --seed --force

demo:
	$(COMPOSE) exec app php artisan db:seed --class=DemoSeeder --force

taxonomy:
	$(COMPOSE) exec app php artisan gmtj:taxonomy:sync

backup:
	@mkdir -p $(DATA_DIR)/backups
	$(COMPOSE) exec app php artisan backup:run

backup-sql:
	@mkdir -p $(DATA_DIR)/backups
	$(COMPOSE) exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB"' | gzip > "$(DATA_DIR)/backups/gmtj-$(date +%Y%m%d-%H%M%S).sql.gz"
	@ls -lh $(DATA_DIR)/backups | tail -1

backup-list:
	$(COMPOSE) exec app php artisan backup:list

backup-clean:
	$(COMPOSE) exec app php artisan backup:clean

restore:
	@test -n "$(FILE)" || (echo "Usage: make restore FILE=data/backups/gmtj-YYYYmmdd-HHMMSS.sql.gz" && exit 1)
	@test -f "$(FILE)" || (echo "Backup not found: $(FILE)" && exit 1)
	gunzip -c "$(FILE)" | $(COMPOSE) exec -T db sh -c 'psql -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'
	@echo "Restore completed from $(FILE)"

verify-no-volumes:
	@if docker volume ls --format '{{.Name}}' | grep -q '^gmtj'; then \
		echo "Project volumes found:"; docker volume ls; exit 1; \
	fi
	@echo "No project Docker volumes exist."

versions:
	$(COMPOSE) exec app sh -lc 'php -v | head -1; composer --version; php artisan --version'