#!/bin/sh
set -e

php artisan migrate --force

# Safe to run on every container start, not just the first: UnitSeeder is
# idempotent (skips if units already exist) precisely so this doesn't fail with
# a duplicate-key error on a second `docker compose up`.
php artisan db:seed --force

# --no-reload is required for PHP_CLI_SERVER_WORKERS to take effect — without it,
# Laravel's serve command wraps the built-in server in a file-watching reloader
# that silently falls back to a single (non-concurrent) process (see
# docs/agent-logbook.md, milestone 2's concurrency test).
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
