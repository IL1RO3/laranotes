#!/bin/sh
# Container start-up: wait for the database, migrate both schemas, cache config,
# then hand the process over to php-fpm.
set -eu

: "${APP_KEY:?APP_KEY is required}"
: "${JWT_SECRET:?JWT_SECRET is required}"

if [ "${DB_WAIT:-1}" = "1" ]; then
  echo "[entrypoint] waiting for ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306}"
  DB_WAIT_TIMEOUT="${DB_WAIT_TIMEOUT:-60}" php -r '
    $dsn  = sprintf("mysql:host=%s;port=%s", getenv("DB_HOST") ?: "127.0.0.1", getenv("DB_PORT") ?: "3306");
    for ($end = time() + (int) getenv("DB_WAIT_TIMEOUT"); time() < $end; sleep(2)) {
        try {
            new PDO($dsn, (string) getenv("DB_USERNAME"), (string) getenv("DB_PASSWORD"));
            exit(0);
        } catch (Throwable) {
        }
    }
    fwrite(STDERR, "[entrypoint] database unreachable, giving up\n");
    exit(1);
  '
fi

if [ "${RUN_MIGRATIONS:-1}" = "1" ]; then
  php artisan migrate --force --no-interaction
  php artisan migrate --force --no-interaction --database=private --path=database/migrations/private
fi

# Resolves every env() call into one file; env changes need a restart.
php artisan config:cache --no-interaction

echo "[entrypoint] starting: $*"
exec "$@"