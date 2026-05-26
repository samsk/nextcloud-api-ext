#!/bin/sh
set -e

NC_ROOT="${NC_ROOT:-/usr/src/nextcloud}"
export INTEGRATION_TEST=1
export NC_ROOT

cd "$(dirname "$0")/.."

if [ ! -f "${NC_ROOT}/lib/base.php" ]; then
	echo "Nextcloud not found at ${NC_ROOT}"
	exit 1
fi

if [ ! -f vendor/bin/phpunit ]; then
	composer install --no-interaction --no-progress
fi

echo "Waiting for database..."
for i in $(seq 1 30); do
	if php -r "
		require '${NC_ROOT}/config/config.php';
		\$host = getenv('MYSQL_HOST') ?: \$CONFIG['dbhost'];
		new PDO(
			'mysql:host=' . \$host . ';dbname=' . \$CONFIG['dbname'],
			\$CONFIG['dbuser'],
			\$CONFIG['dbpassword']
		);
		echo 'ok';
	" 2>/dev/null | grep -q ok; then
		break
	fi
	if [ "$i" -eq 30 ]; then
		echo "Database not ready"
		exit 1
	fi
	sleep 2
done

exec ./vendor/bin/phpunit -c phpunit.integration.xml "$@"
