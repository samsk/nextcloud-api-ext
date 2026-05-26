#!/bin/sh
# Wait until Nextcloud serves status.php with installed=true
set -e

COMPOSE_FILES="-f docker-compose.yml -f docker-compose.integration.yml"
NC_URL="${NEXTCLOUD_URL:-http://127.0.0.1}"

echo "Preparing Nextcloud file permissions..."
docker compose $COMPOSE_FILES exec -T -u root nextcloud \
	chown -R www-data:www-data /var/www/html 2>/dev/null || true

docker compose $COMPOSE_FILES exec -T -u www-data nextcloud \
	php occ maintenance:mode --off 2>/dev/null || true

docker compose $COMPOSE_FILES exec -T -u www-data nextcloud \
	php occ app:enable nextcloud_api_ext 2>/dev/null || true

echo "Waiting for ${NC_URL}/status.php..."
for i in $(seq 1 90); do
	if docker compose $COMPOSE_FILES exec -T nextcloud \
		curl -sf "${NC_URL}/status.php" 2>/dev/null | grep -q '"installed":true'; then
		echo "Nextcloud is ready"
		exit 0
	fi
	sleep 2
done

echo "Nextcloud HTTP not ready"
docker compose $COMPOSE_FILES logs nextcloud --tail 20
exit 1
