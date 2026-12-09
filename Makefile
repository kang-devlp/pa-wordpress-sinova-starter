.PHONY: up down restart logs setup wp lint test build-zip purge-cache debug-log reset

up:
	docker compose up -d --build

down:
	docker compose down

restart:
	docker compose restart wordpress

logs:
	docker compose logs -f wordpress

setup:
	docker compose run --rm wpcli sh /usr/local/bin/sinova-bootstrap.sh

wp:
	docker compose run --rm wpcli wp $(CMD)

lint:
	docker compose run --rm --no-deps -v "$(CURDIR):/work" -w /work wordpress sh -c 'find wordpress-mu-plugins wordpress-plugin-wrapper tests scripts -name "*.php" -print0 | xargs -0 -n1 php -l'

test:
	docker compose run --rm --no-deps -v "$(CURDIR):/work" -w /work wordpress php scripts/run-tests.php

build-zip:
	sh scripts/build-plugin-zip.sh

purge-cache:
	docker compose exec wordpress rm -rf /var/www/html/wp-content/cache/pa-homepage.html /var/www/html/wp-content/cache/pa-pages/*.html
	@echo "Cache HTML PA SINOVA dibersihkan."

debug-log:
	docker compose exec wordpress sh -c 'touch /var/www/html/wp-content/debug.log && tail -n 100 -f /var/www/html/wp-content/debug.log'

reset:
	docker compose down -v
	docker compose up -d --build --wait
	docker compose run --rm wpcli sh /usr/local/bin/sinova-bootstrap.sh
