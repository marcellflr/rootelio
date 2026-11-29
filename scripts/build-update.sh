#!/usr/bin/env bash
# Baut ein Update-Paket (Werkbank + Website) für System → Updates in der Werkbank.
#   bash scripts/build-update.sh
# Ergebnis: release/rootelio-update-<version>.zip – enthält KEINE Zugangsdaten.
set -euo pipefail
cd "$(dirname "$0")/.."

UNTRACKED=$(git ls-files --others --exclude-standard -- backend/app backend/public backend/update website)
if [ -n "$UNTRACKED" ]; then
  echo "Abbruch: nicht eingecheckte Dateien würden fehlen:"; echo "$UNTRACKED"; exit 1
fi

VERSION=$(php -r 'echo (require "backend/app/version.php")["version"];')
OUT=release
STAGE=$OUT/update-build
rm -rf "$STAGE" && mkdir -p "$STAGE/site"

echo "→ Website-Dateien (Stylesheet, Skripte, Formular) – die Seiten selbst erzeugt die Werkbank nach dem Update aus deinen Inhalten"
cp -a website/. "$STAGE/site/"
rm -f "$STAGE/site/api/kontakt.config.php"

echo "→ Werkbank übernehmen"
for p in app public update tools .htaccess README.md; do cp -a "backend/$p" "$STAGE/"; done
rm -f "$STAGE/app/config.php" "$STAGE/app/install-secrets.php"

php -r '
$v = require "backend/app/version.php";
echo json_encode(["app" => "rootelio-werkbank", "version" => $v["version"], "released" => $v["released"],
  "built_at" => date("c"), "min_php" => "8.1", "changes" => $v["changes"],
  "commit" => trim((string)shell_exec("git rev-parse --short HEAD"))], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
' > "$STAGE/update.json"

ZIP="$OUT/rootelio-update-$VERSION.zip"
rm -f "$ZIP"
(cd "$STAGE" && zip -qr -X "../$(basename "$ZIP")" .)
rm -rf "$STAGE"
echo "✓ $ZIP ($(du -h "$ZIP" | cut -f1)) – Version $VERSION"
