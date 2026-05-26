#!/bin/sh
# HTTP API checks via curl inside nextcloud container
set -e

COMPOSE_FILES="-f docker-compose.yml -f docker-compose.integration.yml"
ADMIN_PASS="${NEXTCLOUD_ADMIN_PASSWORD:-admin_password}"
BASE="http://127.0.0.1/index.php/apps/nextcloud_api_ext/api/v1/users"

echo "HTTP: fields endpoint..."
docker compose $COMPOSE_FILES exec -T nextcloud \
	curl -sf -u "admin:${ADMIN_PASS}" "${BASE}/fields" | grep -q '"email"'

echo "HTTP: unauthenticated search denied..."
STATUS=$(docker compose $COMPOSE_FILES exec -T nextcloud \
	curl -s -o /dev/null -w "%{http_code}" "${BASE}/search?query=test")
case "$STATUS" in
	401|403) ;;
	*) echo "Expected 401/403, got ${STATUS}"; exit 1 ;;
esac

echo "HTTP integration checks passed"
