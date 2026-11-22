#!/usr/bin/env bash
# Copy the shared "More from Alovio" module (~/alovio-more) into lib/alovio-more — runtime files only.
# Run before a release; the module's own repo is the source of truth, never edit lib/ by hand.
set -euo pipefail
HERE="$(cd "$(dirname "$0")/.." && pwd)"
SRC="${ALOVIO_MORE:-$HOME/alovio-more}"
"$SRC/bin/refresh-catalog.sh"
rm -rf "$HERE/lib/alovio-more"
mkdir -p "$HERE/lib/alovio-more"
cp "$SRC/alovio-more.php" "$SRC/catalog.json" "$HERE/lib/alovio-more/"
cp -R "$SRC/src" "$SRC/views" "$SRC/assets" "$HERE/lib/alovio-more/"
echo "lib/alovio-more ← $SRC ($(grep -o "'[0-9.]*';" "$SRC/alovio-more.php" | head -1))"
