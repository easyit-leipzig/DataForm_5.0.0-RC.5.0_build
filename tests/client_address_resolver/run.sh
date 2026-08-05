#!/usr/bin/env sh
set -eu
PHP_BIN="${PHP_BIN:-php}"
exec "$PHP_BIN" "$(dirname "$0")/run.php"
