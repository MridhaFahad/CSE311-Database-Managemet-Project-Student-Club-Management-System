#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")"
if [ "${1:-}" = sqlite ]; then export DB_DRIVER=sqlite; fi
php scripts/setup.php
printf 'Open http://localhost:8000 (Ctrl+C to stop).\n'
exec php -S localhost:8000 -t public
