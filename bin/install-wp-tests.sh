#!/usr/bin/env bash
# Provision the WordPress PHPUnit integration test environment WITHOUT Docker,
# using the MySQL of a running Local site and a dedicated, disposable test DB.
#
# Usage: bin/install-wp-tests.sh [--force]
# Env overrides: DB_NAME, WP_VERSION, LOCAL_SITE_ID, SITE_PUB, WP_TESTS_ROOT, DB_SOCK, DP_PHP
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"

DB_NAME="${DB_NAME:-dp_events_tests}"
WP_VERSION="${WP_VERSION:-7.0}"
# LOCAL_SITE_ID: the Local site whose MySQL to use (optional when only one Local site is running).
# SITE_PUB: that site's public folder, to read DB_USER / DB_PASSWORD from its wp-config.php (optional; defaults to root/root).
LOCAL_SITE_ID="${LOCAL_SITE_ID:-}"
SITE_PUB="${SITE_PUB:-}"
WP_TESTS_ROOT="${WP_TESTS_ROOT:-$HOME/.cache/dp-events/wp-tests}"
WP_CORE_DIR="$WP_TESTS_ROOT/wordpress"
WP_TESTS_DIR="$WP_TESTS_ROOT/wordpress-tests-lib"
FORCE="${1:-}"

# --- Resolve Local's MySQL socket -------------------------------------------
LAS_RUN="$HOME/Library/Application Support/Local/run"
if [ -n "${DB_SOCK:-}" ]; then
  SOCK="$DB_SOCK"
else
  SOCK="$LAS_RUN/$LOCAL_SITE_ID/mysql/mysqld.sock"
  if [ ! -S "$SOCK" ]; then
    shopt -s nullglob
    socks=( "$LAS_RUN"/*/mysql/mysqld.sock )
    shopt -u nullglob
    if [ "${#socks[@]}" -eq 1 ]; then
      SOCK="${socks[0]}"
    else
      echo "ERROR: cannot resolve a unique Local MySQL socket under $LAS_RUN." >&2
      echo "       Start one Local site, or set DB_SOCK / LOCAL_SITE_ID." >&2
      exit 1
    fi
  fi
fi
[ -S "$SOCK" ] || { echo "ERROR: MySQL socket not found at $SOCK — is the Local site running?" >&2; exit 1; }

# --- DB credentials from the site's wp-config -------------------------------
cfg="$SITE_PUB/wp-config.php"
DB_USER=""
DB_PASS=""
if [ -n "$SITE_PUB" ] && [ -f "$cfg" ]; then
  DB_USER="$(grep -E "define\( *'DB_USER'" "$cfg" 2>/dev/null | sed -E "s/.*'DB_USER', *'([^']*)'.*/\1/" | head -1 || true)"
  DB_PASS="$(grep -E "define\( *'DB_PASSWORD'" "$cfg" 2>/dev/null | sed -E "s/.*'DB_PASSWORD', *'([^']*)'.*/\1/" | head -1 || true)"
fi
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"

PHP="$(bash "$HERE/dp-php.sh")"

echo "PHP:    $PHP"
echo "Socket: $SOCK"
echo "DB:     $DB_NAME (user=$DB_USER)"
echo "Dir:    $WP_TESTS_ROOT"
echo "WP ver: $WP_VERSION"

# --- (Re)create the disposable test database via PHP+mysqli -----------------
"$PHP" -d display_errors=1 -r '
list(, $sock, $u, $p, $db) = $argv;
$m = @mysqli_connect("localhost", $u, $p, "", 0, $sock);
if (!$m) { fwrite(STDERR, "DB connect failed: " . mysqli_connect_error() . "\n"); exit(1); }
mysqli_query($m, "DROP DATABASE IF EXISTS `" . $db . "`");
if (!mysqli_query($m, "CREATE DATABASE `" . $db . "` DEFAULT CHARACTER SET utf8mb4")) {
    fwrite(STDERR, "CREATE DATABASE failed: " . mysqli_error($m) . "\n"); exit(1);
}
echo "test DB `$db` (re)created\n";
' "$SOCK" "$DB_USER" "$DB_PASS" "$DB_NAME"

mkdir -p "$WP_CORE_DIR" "$WP_TESTS_DIR"

# --- WordPress core (used by the test framework) ----------------------------
if [ "$FORCE" = "--force" ] || [ ! -f "$WP_CORE_DIR/wp-load.php" ]; then
  echo "Downloading WordPress core $WP_VERSION ..."
  tmp="$(mktemp -d)"
  if ! curl -fsSL "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" -o "$tmp/wp.tar.gz"; then
    echo "  (falling back to latest)"; curl -fsSL "https://wordpress.org/latest.tar.gz" -o "$tmp/wp.tar.gz"
  fi
  tar xzf "$tmp/wp.tar.gz" -C "$tmp"
  rm -rf "$WP_CORE_DIR"; mv "$tmp/wordpress" "$WP_CORE_DIR"
  rm -rf "$tmp"
fi

# --- WordPress test library (wordpress-develop tests/phpunit) ----------------
if [ "$FORCE" = "--force" ] || [ ! -f "$WP_TESTS_DIR/includes/functions.php" ]; then
  echo "Downloading WordPress test library $WP_VERSION ..."
  tmp="$(mktemp -d)"
  if ! curl -fsSL "https://github.com/WordPress/wordpress-develop/archive/refs/tags/${WP_VERSION}.tar.gz" -o "$tmp/wpd.tar.gz"; then
    echo "  (tag $WP_VERSION not found, falling back to trunk)"
    curl -fsSL "https://github.com/WordPress/wordpress-develop/archive/refs/heads/trunk.tar.gz" -o "$tmp/wpd.tar.gz"
  fi
  tar xzf "$tmp/wpd.tar.gz" -C "$tmp"
  src="$(ls -d "$tmp"/wordpress-develop-*/tests/phpunit 2>/dev/null | head -1)"
  [ -n "$src" ] || { echo "ERROR: tests/phpunit not found in wordpress-develop download." >&2; exit 1; }
  rm -rf "$WP_TESTS_DIR/includes" "$WP_TESTS_DIR/data"
  cp -R "$src/includes" "$WP_TESTS_DIR/includes"
  cp -R "$src/data" "$WP_TESTS_DIR/data"
  rm -rf "$tmp"
fi

# --- wp-tests-config.php (DB_HOST encodes the socket) -----------------------
# WP_PHP_BINARY is spawned by the WP test bootstrap via an UNQUOTED shell command,
# which breaks on the spaces in Local's PHP path. Point it at a space-free symlink.
PHP_BIN_LINK="$WP_TESTS_ROOT/php"
ln -sf "$PHP" "$PHP_BIN_LINK"

cat > "$WP_TESTS_DIR/wp-tests-config.php" <<CFG
<?php
define( 'ABSPATH', '${WP_CORE_DIR}/' );
define( 'WP_DEFAULT_THEME', 'default' );
define( 'DB_NAME', '${DB_NAME}' );
define( 'DB_USER', '${DB_USER}' );
define( 'DB_PASSWORD', '${DB_PASS}' );
define( 'DB_HOST', 'localhost:${SOCK}' );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );
\$table_prefix = 'wptests_';
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'DP Events Test Suite' );
define( 'WP_PHP_BINARY', '${PHP_BIN_LINK}' );
define( 'WP_DEBUG', true );
CFG

echo ""
echo "WordPress test harness ready (Docker-free)."
echo "WP_TESTS_DIR=$WP_TESTS_DIR"
