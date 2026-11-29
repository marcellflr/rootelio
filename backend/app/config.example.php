<?php
/**
 * ROOTELIO Werkbank – Konfiguration.
 * Diese Datei nach app/config.php kopieren und ausfüllen. app/config.php wird NICHT eingecheckt.
 */
$kas = 'wXXXXXXX.kasserver.com'; // all-inkl: steht im KAS beim Postfach

return [
    // Öffentliche Adresse des Backends, ohne Slash am Ende
    'base_url' => 'https://app.rootelio.de',

    // 'production' blendet Fehler aus, 'development' zeigt sie an
    'env' => 'production',

    // Datenbank (KAS → Datenbanken). Lokal geht auch SQLite:
    // 'db' => ['dsn' => 'sqlite:' . __DIR__ . '/../storage/dev.sqlite'],
    'db' => [
        'dsn'      => 'mysql:host=localhost;dbname=d0xxxxxx;charset=utf8mb4',
        'user'     => 'd0xxxxxx',
        'password' => '',
    ],

    // Postfächer. Schlüssel (info, marcel) nicht mehr ändern, sobald Tickets existieren.
    // 'system' => true: über dieses Postfach gehen Benachrichtigungen und Backups raus.
    // 'intake' => true: Anfragen aus dem Website-Formular landen bei diesem Postfach.
    'mail_accounts' => [
        'info' => [
            'label'   => 'info@',
            'address' => 'info@rootelio.de',
            'name'    => 'ROOTELIO',
            'system'  => true,
            'intake'  => true,
            'imap'    => ['host' => $kas, 'port' => 993, 'encryption' => 'ssl', 'user' => 'info@rootelio.de', 'password' => ''],
            'smtp'    => ['host' => $kas, 'port' => 465, 'encryption' => 'ssl', 'user' => 'info@rootelio.de', 'password' => ''],
        ],
        'marcel' => [
            'label'   => 'marcel@',
            'address' => 'marcel@rootelio.de',
            'name'    => 'Marcel Löffler · ROOTELIO',
            'imap'    => ['host' => $kas, 'port' => 993, 'encryption' => 'ssl', 'user' => 'marcel@rootelio.de', 'password' => ''],
            'smtp'    => ['host' => $kas, 'port' => 465, 'encryption' => 'ssl', 'user' => 'marcel@rootelio.de', 'password' => ''],
        ],
    ],

    // Einmaliger Token für /setup (Tabellen anlegen + ersten Inhaber-Zugang). Danach leeren.
    'setup_token' => '',

    // Token für den Cronjob https://app.rootelio.de/cron/<token> (mind. 16 Zeichen, a-z 0-9 - _)
    'cron_token' => '',

    // Gemeinsamer Schlüssel mit der Website (public/api/kontakt.config.php dort), mind. 32 Zeichen
    'intake_token' => '',

    // Lange Zufallszeichenkette (für IP-Hashing und Verschlüsselung der 2FA-Schlüssel)
    'app_secret' => 'bitte-durch-zufaelligen-langen-string-ersetzen',
];
