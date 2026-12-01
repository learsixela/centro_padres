.PHONY: setup up down test pint pint-test fresh build shell backup retencion-simular

setup:
	bash docker/setup.sh

up:
	docker compose up -d

down:
	docker compose down

test:
	docker compose exec app ./vendor/bin/pest

pint:
	docker compose exec app ./vendor/bin/pint

pint-test:
	docker compose exec app ./vendor/bin/pint --test

# Solo desarrollo: borra la base y vuelve a sembrar datos ficticios.
fresh:
	docker compose exec app php artisan migrate:fresh --seed

build:
	docker compose exec app npm run build

shell:
	docker compose exec app bash

# Respaldo cifrado manual (ver README, "Respaldos").
backup:
	docker compose exec app bash docker/backup.sh

# Retención: simulación (no cambia nada).
retencion-simular:
	docker compose exec app php artisan cpp:retencion --dry-run
