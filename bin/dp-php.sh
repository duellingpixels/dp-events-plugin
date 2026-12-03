#!/usr/bin/env bash
# Resolve the PHP binary for dp-events tooling (tests, phpstan).
# Priority: $DP_PHP, then newest Local bundled php-8.3, then `php` on PATH.
set -euo pipefail

if [ -n "${DP_PHP:-}" ]; then
  echo "$DP_PHP"
  exit 0
fi

LAS="$HOME/Library/Application Support/Local/lightning-services"
cand="$(ls -d "$LAS"/php-8.3*/bin/darwin*/bin/php 2>/dev/null | sort -V | tail -1 || true)"
if [ -n "$cand" ] && [ -x "$cand" ]; then
  echo "$cand"
  exit 0
fi

if command -v php >/dev/null 2>&1; then
  command -v php
  exit 0
fi

echo "ERROR: no PHP found. Install PHP or set DP_PHP." >&2
exit 1
