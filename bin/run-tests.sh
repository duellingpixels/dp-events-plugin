#!/usr/bin/env bash
# Run a PHPUnit suite without Docker.
# Usage: bin/run-tests.sh unit|integration [extra phpunit args...]
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/.." && pwd)"
SUITE="${1:-}"; shift || true

PHP="$(bash "$HERE/dp-php.sh")"
WP_TESTS_ROOT="${WP_TESTS_ROOT:-$HOME/.cache/dp-events/wp-tests}"
WP_TESTS_DIR="$WP_TESTS_ROOT/wordpress-tests-lib"

cd "$ROOT"

case "$SUITE" in
  unit)
    exec "$PHP" vendor/bin/phpunit --testsuite unit "$@"
    ;;
  integration)
    if [ ! -f "$WP_TESTS_DIR/includes/functions.php" ]; then
      echo "ERROR: WordPress test library not installed at $WP_TESTS_DIR" >&2
      echo "       Run: npm run test:setup   (requires a Local site running)" >&2
      exit 1
    fi
    exec env DP_INTEGRATION=1 WP_TESTS_DIR="$WP_TESTS_DIR" "$PHP" vendor/bin/phpunit --testsuite integration "$@"
    ;;
  *)
    echo "usage: bin/run-tests.sh unit|integration [phpunit args]" >&2
    exit 1
    ;;
esac
