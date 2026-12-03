#!/usr/bin/env bash
#
# Build a clean, production-ready plugin zip.
#
#   - compiles the block assets (npm run build)
#   - stages only the files a production site needs (per .distignore)
#   - verifies the compiled build/ made it into the stage
#   - produces dist/dp-events-<version>.zip with a top-level dp-events/ folder
#
# The plugin has no runtime Composer dependencies (composer.json `require` is
# php-only) and ships a PSR-4 fallback autoloader, so vendor/ is intentionally
# excluded — nothing in src/ needs it at runtime.
#
# Usage: npm run plugin:zip   (or: bash bin/build-release.sh)

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

SLUG="dp-events"
VERSION="$(grep -m1 -E '^\s*\*\s*Version:' dp-events.php | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' || true)"
if [ -z "${VERSION}" ]; then
    echo "ERROR: could not read Version from dp-events.php" >&2
    exit 1
fi

DIST="$ROOT/dist"
STAGE="$DIST/$SLUG"
ZIP_NAME="${SLUG}-${VERSION}.zip"

echo "==> DP Events release build — version ${VERSION}"

echo "==> Compiling block assets (npm run build)"
npm run build

echo "==> Staging into dist/${SLUG}/"
rm -rf "$STAGE" "$DIST/$ZIP_NAME"
mkdir -p "$STAGE"
rsync -a --exclude-from="$ROOT/.distignore" ./ "$STAGE/"

# Compiled assets MUST ship — fail loudly if missing.
for required in build/index.js build/multivenue-view.js dp-events.php readme.txt; do
    if [ ! -e "$STAGE/$required" ]; then
        echo "ERROR: required file '$required' missing from stage — aborting." >&2
        exit 1
    fi
done

echo "==> Zipping dist/${ZIP_NAME}"
( cd "$DIST" && zip -rqX "$ZIP_NAME" "$SLUG" )

SIZE="$(du -h "$DIST/$ZIP_NAME" | cut -f1)"
echo "==> Done: dist/${ZIP_NAME} (${SIZE})"
echo "==> Contents (top level):"
( cd "$DIST" && unzip -l "$ZIP_NAME" | awk 'NR>3 {print $4}' | sed '/^$/d' | awk -F/ '{print $2}' | sort -u | sed 's/^/    /' | head -40 )
