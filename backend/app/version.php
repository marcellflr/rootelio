<?php
// Aktuelle Version – wird beim Bauen eines Update-Pakets in update.json übernommen.
return [
    'version'  => '0.6.6',
    'released' => '2026-12-07',
    'changes'  => [
        'Startseite: neuer Einstieg mit animierter Darstellung, wie eine Anfrage vom Handy sortiert im Büro ankommt (ruhiges Standbild bei „Bewegung reduzieren“)',
        'Startseite: „Kommt dir das bekannt vor?“ zum Antippen – mit kurzer Rückmeldung, wie viel davon zutrifft',
        'Startseite: neuer Abschnitt „Erst sehen. Dann entscheiden.“ mit drei Demo-Beispielen ohne Namen der Betriebe – im CMS unter Startseite pflegbar',
        'Fix: Buttons im Startseiten-Hero auf dem Handy mittig',
        'Kontaktseite: Terminauswahl direkt neben dem Kontaktformular (erscheint nur, wenn Termine frei sind)',
        '„Lass uns sprechen“ führt wieder immer zur Kontaktseite, „Termin buchen“ springt dort zur Terminauswahl',
        'Fix: „Termin buchen“ auf Kontaktseite und Buttons erscheint jetzt automatisch, sobald online Termine frei sind – ohne die Website neu zu veröffentlichen',
        'Neu: echte Referenzbilder von Pure Ice 24 (mit Beispieldaten) – Titelbild und Galerie „Einblicke“ auf der Projektseite, Titelbild auch auf Startseite und Projektübersicht',
        'CMS: mitgelieferte Bilder sind im Editor auswählbar und gehen beim Speichern nicht mehr verloren',
        'Video-Anbieter einstellbar (Termine › Einstellungen): meet.jit.si, Freifunk München (Server in Deutschland, ohne Anmeldung) oder eigener Jitsi-Server',
        'Video-Links werden pro Buchung gespeichert – ein Anbieterwechsel ändert keine bereits verschickten Links',
        'Datenschutz: Anonymisierung nach 12 Monaten erfasst jetzt auch Terminbuchungen, Gesprächsnotizen und Verlaufseinträge',
        'Datenschutz: keine IP-Prüfwerte mehr bei Buchungen; Spamschutz-Einträge werden täglich nach 2 Tagen gelöscht',
        'Neu: Terminbuchung – Kunden buchen ihr kostenloses Erstgespräch direkt auf rootelio.de/termin (Telefon, Video oder vor Ort)',
        'Freie Zeiten pflegst du unter Arbeit › Termine, auf Wunsch wöchentlich wiederholt',
        'iCloud-Abgleich: privat belegte Zeiten werden online automatisch ausgeblendet (App-spezifisches Passwort, nur frei/belegt)',
        'Jede Buchung wird zum Ticket „Erstgespräch geplant“; Bestätigung mit Kalendereintrag, Jitsi-Link und Absage-Link, Erinnerung am Vortag',
        'Gebuchte Termine als Kalenderabo fürs iPhone, nächste Termine auf der Übersicht',
        'Neu: Pakete „Anfragen-Ordnung“ und „Betreuung“ auf der Leistungsseite – im CMS pflegbar und im Angebot per Klick übernehmbar',
        'Buttons „Termin buchen“ auf der Website, sobald die Buchung eingeschaltet ist (danach einmal veröffentlichen)',
    ],
];
