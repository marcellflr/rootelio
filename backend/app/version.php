<?php
// Aktuelle Version – wird beim Bauen eines Update-Pakets in update.json übernommen.
return [
    'version'  => '0.2.2',
    'released' => '2026-11-29',
    'changes'  => [
        'Postfächer: Anmeldung überträgt jetzt jedes Zeichen sicher (Umlaute, €, §, Anführungszeichen)',
        'Postfächer: Leerzeichen am Passwort-Ende (beim Kopieren) werden automatisch erkannt',
        'Postfächer: optional anderer Benutzername (z. B. Postfachname m0123456), Fehlermeldung zeigt die genaue Antwort des Servers',
        'Postfächer: nach abgelehnter Anmeldung 30 Minuten Pause, damit der Mailserver den Zugang nicht sperrt',
    ],
];
