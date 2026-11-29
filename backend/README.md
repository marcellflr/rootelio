# ROOTELIO Werkbank

Internes Backend: Jede Anfrage – Website-Formular, Mail an `info@` oder `marcel@`, Anruf – wird ein Ticket. Aus einem Ticket wird mit einem Klick ein Projekt.

- **Stack:** PHP 8.1+ und MySQL. Kein Framework, kein Composer, kein Build. Läuft auf All-Inkl.
- **Herkunft:** Kern (Datenbank, IMAP-Client, Mail-Parser, SMTP, CSRF, Rate-Limit, Backup) aus dem Pure-Ice-Panel übernommen und auf mehrere Postfächer erweitert.
- **Plan & Ausbaustufen:** [`../docs/03-backend-plan.md`](../docs/03-backend-plan.md)

## Was drin ist (Stufe 1)

| Bereich | Inhalt |
|---|---|
| Anmeldung | Passwort (mind. 12 Zeichen) + **Zwei-Faktor-Pflicht** (TOTP, jede Authenticator-App). Schlüssel verschlüsselt gespeichert, Codes nicht wiederverwendbar, Rate-Limit. |
| Rechte | **Inhaber** (alles), **Mitarbeiter** (Tickets freigegebener Postfächer, Projekte, Kunden), **Unterstützung** (nur zugewiesene Tickets und Projekte, in denen er Mitglied ist). Antworten nur aus freigegebenen Postfächern. |
| Postfächer | Beliebig viele (Konfiguration). Abgleich alle 10 Min. per Cronjob, sonst beim Öffnen. Mails bleiben **immer** im Postfach. |
| Sortierung | Ticketnummer im Betreff / Mail-Threading → bestehendes Ticket. Newsletter, Systemmails, Abwesenheitsnotizen → „Sonstige Mails“ (mit einem Klick doch zum Ticket). Sonst → neues Ticket. |
| Tickets | Status, Zuständigkeit, Wiedervorlage, interne Notizen, Antworten mit Textbausteinen, Anhänge (auch aus eingehenden Mails), Verlauf. Antworten am Handy/in Outlook werden aus „Gesendet“ übernommen. |
| Projekte | Phasen wie auf der Website (Verstehen → Durchdenken → Entwickeln → Betreuung), Notizen mit Vorlage „Erstgespräch“, Aufgaben, Dateien, Links, Verweis auf den Passwort-Tresor, Mitglieder. |
| Kunden | Kundenakte entsteht automatisch beim Projekt; neue Tickets derselben Adresse werden zugeordnet. |
| System | Team & Rechte, Postfach-Status, Einstellungen, Textbausteine, nächtliche Backups, Protokoll. |
| Website (CMS) | Alle Texte, Listen, Bilder und Google-Angaben von rootelio.de bearbeiten. Speichern → Vorschau → Veröffentlichen schreibt statische HTML-Seiten in den Ordner der Website. Mediathek mit automatischer Verkleinerung. Inhalte liegen in der Datenbank und überstehen Updates. |
| Datenschutz | Abgesagte Tickets ohne Projekt werden nach 12 Monaten (einstellbar) anonymisiert. Dateien liegen in der Datenbank (Teil jedes Backups). Strenge CSP, `noindex`. |

## Installation auf All-Inkl

1. **Subdomain** `app.rootelio.de` im KAS anlegen, SSL (Let's Encrypt) aktivieren.
2. **Datenbank** anlegen (KAS → Datenbanken).
3. **Postfächer** `info@rootelio.de` und `marcel@rootelio.de` anlegen (falls noch nicht geschehen).
4. `app/config.example.php` → `app/config.php` kopieren und ausfüllen:
   - `db`: Zugangsdaten aus Schritt 2
   - `mail_accounts`: Server (`wXXXXXXX.kasserver.com`) und Passwort je Postfach
   - `setup_token`, `cron_token`, `intake_token`, `app_secret`: jeweils eine lange Zufallszeichenkette (z. B. `openssl rand -hex 24`)
   - ⚠️ `app_secret` danach **nie mehr ändern** – sonst sind alle 2FA-Einrichtungen ungültig.
5. Ordner `backend/` per SFTP hochladen, z. B. nach `/werkbank/`.
6. Domain-Ziel von `app.rootelio.de` im KAS auf **`/werkbank/public/`** setzen. PHP-Version **8.1 oder neuer**.
7. `https://app.rootelio.de/setup` aufrufen → Token eingeben, Inhaber-Zugang anlegen → anmelden → 2FA einrichten.
8. `setup_token` in `app/config.php` wieder leeren.
9. **Cronjob** (KAS → Tools → Cronjobs): `https://app.rootelio.de/cron/<cron_token>`, alle 10 Minuten.
10. **Website verbinden:** Auf dem Server der Website die Datei `api/kontakt.config.php` anlegen:
    ```php
    <?php return ['intake_url' => 'https://app.rootelio.de/api/anfrage', 'intake_token' => '<intake_token aus Schritt 4>'];
    ```
    Ist die Werkbank nicht erreichbar, schickt das Formular die Anfrage automatisch per Mail.

## Teammitglied hinzufügen

Team & Rechte → Zugang anlegen → Rolle wählen → Einmal-Passwort **persönlich** weitergeben. Die Person richtet bei der ersten Anmeldung ihre 2FA ein. Für einen Unterstützer: Rolle „Unterstützung“, kein Postfach – er sieht nur, was du ihm zuweist.

## Website

Die Website wird von der Werkbank erzeugt (`app/site/*.php` + Inhalte aus `app/lib/SiteSchema.php`). Statische Dateien (Stylesheet, Skript, Kontaktformular) liegen im Repo unter `website/` und kommen per Update-Paket auf den Server. Nach jedem Update erzeugt die Werkbank die Seiten mit deinen Inhalten neu.

Ohne Datenbank (z. B. fürs Installationspaket): `php backend/tools/render-site.php <ordner>`.

## Tests

```bash
php tests/run.php          # 69 Logik-Tests (SQLite, ohne Netzwerk)
```

`tests/e2e.cjs` ist ein Browser-Test (Playwright) gegen einen laufenden Server mit Test-IMAP-Server (Dovecot) – siehe Kommentare in der Datei.

## Lokal starten

```bash
WERKBANK_CONFIG=/pfad/zu/config.php php -S 127.0.0.1:8090 -t public public/index.php
```

Für SQLite in der Konfiguration `'db' => ['dsn' => 'sqlite:/pfad/dev.sqlite']` setzen. Ohne SMTP-Passwort wird über `mail()` versendet; mit `WERKBANK_MAIL_CAPTURE=/pfad/mail.txt` landen Mails stattdessen in einer Datei.
