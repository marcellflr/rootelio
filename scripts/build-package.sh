#!/usr/bin/env bash
# Baut das Installationspaket für All-Inkl: Website + Werkbank in einem ZIP.
#   bash scripts/build-package.sh
# Ergebnis: release/rootelio-paket-JJJJMMTT.zip
# ACHTUNG: Das ZIP enthält einen Setup-Code und den Schlüssel für das Kontaktformular – nicht ins Git, nicht weitergeben.
set -euo pipefail
cd "$(dirname "$0")/.."

STAMP=$(date +%Y%m%d)
OUT=release
NAME=rootelio-paket-$STAMP
BUILD=$OUT/build/$NAME
rm -rf "$OUT/build" && mkdir -p "$BUILD"

echo "→ Website mit Startinhalten erzeugen"
mkdir -p "$BUILD/rootelio.de"
cp -a website/. "$BUILD/rootelio.de/"
php backend/tools/render-site.php "$BUILD/rootelio.de" >/dev/null

echo "→ Werkbank kopieren"
mkdir -p "$BUILD/werkbank"
rsync -a --exclude 'tests/' --exclude 'app/config.php' --exclude 'app/install-secrets.php' \
  --exclude 'storage/*' --include 'storage/.htaccess' --exclude '.gitignore' backend/ "$BUILD/werkbank/"
mkdir -p "$BUILD/werkbank/storage" && cp backend/storage/.htaccess "$BUILD/werkbank/storage/.htaccess"

echo "→ Schlüssel erzeugen"
ALPHA=ABCDEFGHJKLMNPQRSTUVWXYZ23456789
code_part() { local s=""; for _ in 1 2 3 4; do s+=${ALPHA:$(( $(od -An -N2 -tu2 /dev/urandom) % ${#ALPHA} )):1}; done; echo "$s"; }
SETUP_CODE="$(code_part)-$(code_part)-$(code_part)"
INTAKE_TOKEN=$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n')

cat > "$BUILD/werkbank/app/install-secrets.php" <<EOF
<?php
// Einmalig für den Einrichtungsassistenten. Wird nach der Einrichtung automatisch gelöscht.
return ['setup_code' => '$SETUP_CODE', 'intake_token' => '$INTAKE_TOKEN'];
EOF
cat > "$BUILD/rootelio.de/api/kontakt.config.php" <<EOF
<?php
// Verbindung Kontaktformular → Werkbank. Ist die Werkbank nicht erreichbar, geht die Anfrage per Mail raus.
return ['intake_url' => 'https://app.rootelio.de/api/anfrage', 'intake_token' => '$INTAKE_TOKEN'];
EOF

cat > "$BUILD/LIESMICH.txt" <<EOF
ROOTELIO – Installationspaket ($STAMP)
=====================================

Dein Setup-Code:   $SETUP_CODE
(Wird einmal im Einrichtungsassistenten gebraucht. Dieses Paket nicht weitergeben.)


VORBEREITUNG IM KAS (all-inkl.com → Login → KAS)
------------------------------------------------
1. Domain rootelio.de: SSL-Schutz aktivieren (Let's Encrypt).
2. Subdomain app.rootelio.de anlegen, SSL aktivieren.
3. PHP-Version für beide auf 8.1 oder neuer stellen (Domain bearbeiten → PHP-Version).
4. Datenbanken → Neue Datenbank. Name, Benutzer und Passwort notieren.
5. E-Mail → Postfächer info@rootelio.de und marcel@rootelio.de anlegen (falls noch nicht da).
   Den Server-Namen notieren (Muster: w01a2b3c.kasserver.com).


HOCHLADEN (FTP/SFTP, z. B. mit FileZilla oder dem KAS-Dateimanager)
--------------------------------------------------------------------
Dieses ZIP vorher auf deinem Rechner entpacken (Doppelklick). FTP kann keine ZIPs entpacken.

Schon einmal installiert? Dann zuerst den alten Ordner /werkbank/ auf dem Server komplett LÖSCHEN.
Keine Sorge: Tickets, Projekte und Zugänge liegen in der Datenbank und bleiben erhalten.

1. Den Ordner „werkbank“ (den ganzen Ordner, nicht nur seinen Inhalt) ins Hauptverzeichnis hochladen.
2. Den INHALT von „rootelio.de“ in den Ordner /rootelio.de/ hochladen und vorhandene Dateien überschreiben.
   Wichtig: auch die versteckte Datei .htaccess (FileZilla: Server → Versteckte Dateien anzeigen).
3. Im KAS das Ziel der Subdomain app.rootelio.de auf  /werkbank/public/  setzen (falls noch nicht).

So muss es danach auf dem Server aussehen – bitte kurz prüfen:
  /werkbank/.htaccess
  /werkbank/app/bootstrap.php
  /werkbank/app/install-secrets.php
  /werkbank/public/index.php          ← genau hier, NICHT /werkbank/public/public/index.php
  /werkbank/public/.htaccess
  /werkbank/storage/.htaccess
  /werkbank/update/.htaccess
  /rootelio.de/index.html
  /rootelio.de/.htaccess
  /rootelio.de/api/kontakt.php
  /rootelio.de/api/kontakt.config.php


EINRICHTEN
----------
1. https://app.rootelio.de aufrufen → der Einrichtungsassistent öffnet sich.
2. Setup-Code, Datenbank, Mail-Server und Postfach-Passwörter eintragen → „Einrichten“.
   - Erstinstallation: zusätzlich deinen Zugang anlegen.
   - Neuinstallation über die bestehende Datenbank: Deine Zugänge und Daten bleiben erhalten.
     Du meldest dich mit deinem bisherigen Passwort an und richtest die Zwei-Faktor-App neu ein.
3. Die angezeigte Cronjob-Adresse im KAS unter Tools → Cronjobs eintragen (alle 10 Minuten).
   Bei einer Neuinstallation den alten Cronjob durch die neue Adresse ersetzen.
4. Anmelden und die Zwei-Faktor-App einrichten.

Fertig. Das Kontaktformular auf rootelio.de ist bereits mit der Werkbank verbunden.
Künftige Updates: In der Werkbank unter System → Updates hochladen – ohne FTP.


VOR DEM LIVEGANG
----------------
- AV-Vertrag im KAS abschließen (Verwaltung → AV-Vertrag).
- Datenschutzerklärung prüfen lassen (steht als Entwurf auf der Website).
- Foto auf „Über mich“ ergänzen.
EOF

echo "→ ZIP packen"
(cd "$OUT/build" && rm -f "../$NAME.zip" && zip -qr -X "../$NAME.zip" "$NAME")
rm -rf "$OUT/build"
SIZE=$(du -h "$OUT/$NAME.zip" | cut -f1)
echo "✓ $OUT/$NAME.zip ($SIZE) – Setup-Code: $SETUP_CODE"
