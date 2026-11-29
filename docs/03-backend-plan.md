# ROOTELIO Backend – Plan (Entwurf)

> Status: **Stufe 1 umgesetzt** (`backend/`). Arbeitsname: **„Werkbank“** – interner Name, nach außen unsichtbar.
>
> Entschieden: Kern aus Pure Ice kopiert · Benachrichtigung per Mail (Telegram später) · Rechtesystem mit drei Rollen (Inhaber, Mitarbeiter, Unterstützung) · Website bleibt in Ich-Form, Partner vorerst unterstützend.

## 1. Ausgangslage: Pure Ice ist schon zu 60 % das, was wir brauchen

Das Pure-Ice-Panel (`marcellflr/pureice`, v1.13.1) ist PHP 8.1 + MySQL, ohne Framework, ohne Composer und läuft auf All-Inkl. Diese Bausteine sind dort bereits fertig und erprobt:

| Baustein | Pure Ice | Für ROOTELIO |
|---|---|---|
| Login, Team, CSRF, Rate-Limit | `Auth`, `Csrf`, `RateLimit` | übernehmen, **2FA ergänzen** |
| Eigener IMAP-Client, Mail-Parser | `Imap`, `MailMime` | übernehmen |
| Postfach im Panel (Lesen, Antworten, Anhänge, Gesendet-Ordner) | `Mailbox`, `controllers/mailbox` | übernehmen, **auf 2 Postfächer erweitern** |
| Zuordnung von Antworten (Referenz im Betreff, `In-Reply-To`) | `Mailbox::matchInquiry` | übernehmen |
| Anfragen mit Status, Zuständigkeit, Notizen, Textbausteinen, Verlauf | „Ticket-System light“ | übernehmen, Status anpassen |
| Kundenkartei mit Dublettenerkennung | `Customer` | übernehmen |
| Angebote als PDF mit Annahme-Link | `Offer`, `Pdf` | übernehmen, Positionen = Leistungen |
| Rechnungen (festschreiben, lückenlose Nummern, Storno, SHA-256, Export für Steuerberater) | `Invoice` | übernehmen |
| Cronjob, Backups, Update per ZIP, Hilfe, PWA | `Automation`, `Backup`, `Updater`, `Help` | übernehmen |
| Lager, MHD, Event-Planung, Wetter, Automat, Sorten | – | **weglassen** |

**Entscheidung (Vorschlag):** Den Kern von Pure Ice kopieren und für ROOTELIO weiterentwickeln. Gemeinsame Bausteine kommen nach `app/core/`, damit wir sie später in ein geteiltes Kernpaket auslagern können (→ Basis für Kundenprojekte).

## 2. Ziel

Jede Anfrage – egal ob per Formular, an `marcel@` oder an `info@` – landet als Ticket an einem Ort. Aus einem Ticket wird mit einem Klick ein Projekt, in dem alles zum Projekt gesammelt wird.

```
marcel@ ─┐
info@   ─┼─ Cron (alle 5–10 Min.) ─► Sortierung ─┬─► Ticket (neu oder bestehendes)
Formular ┘   (direkt in die DB)                  └─► „Kein Ticket“ (Newsletter, Rechnungen, System-Mails)
                                                         │
Ticket ── „Gewonnen“ ──► Projekt ──► Angebot ─► Rechnung ─► Betreuung
```

## 3. Hosting

- All-Inkl **Premium** (SSH, Cronjobs, mehrere Datenbanken): reicht.
- Website `rootelio.de` (statisch) und Backend `app.rootelio.de` (PHP) als **getrennte Ordner**. Das Domain-Ziel zeigt jeweils auf `/public`, damit Konfiguration und Daten von außen nicht erreichbar sind.
- Das Kontaktformular der Website schreibt direkt ins Backend (eigener Endpunkt mit Token). Eine Mail geht nur noch als Benachrichtigung raus. Fallback: Ist das Backend nicht erreichbar, wird die Anfrage per `mail()` verschickt wie heute, damit keine verloren geht.
- Backend: `noindex` und `robots.txt` → Disallow, Login nur mit 2FA.

## 4. Datenmodell (Stufe 1)

| Tabelle | Wichtige Felder |
|---|---|
| `users` | Name, E-Mail, Passwort-Hash, **TOTP-Secret**, Rolle |
| `mail_accounts` | Kennung (`marcel`, `info`), Adresse, Anzeigename, Signatur. Zugangsdaten stehen nur in `config.php`. |
| `messages` | Konto, Ordner, UID, `Message-ID`, `In-Reply-To`, `References`, Richtung (ein/aus), Von/An, Betreff, Datum, Text, bereinigtes HTML, `ticket_id` |
| `customers` | wie Pure Ice: K-Nummer, Firma/Person, Kontakt, Adresse, Notizen |
| `tickets` | Referenz `RT-26-0001`, Quelle (Formular/Mail/Telefon), Konto, Betreff, Thema, Status, `assignee_id`, `customer_id`, `snooze_until` (Wiedervorlage), `project_id`, letzte Aktivität |
| `ticket_events` | Verlauf: Mail ein/aus, Notiz, Statuswechsel, Zuweisung |
| `projects` | Referenz `P-26-001`, Kunde, Titel, **Phase**, Verantwortlich, Start, Ziel-Datum, Links (Domain, Live-URL, Repo), Herkunfts-Ticket |
| `project_notes` | Typ (**Erstgespräch**, Anforderung, Entscheidung, Allgemein), Text, Autor |
| `project_tasks` | Titel, erledigt, zuständig, fällig |
| `files` | Datei in der DB (wie Pure Ice → Teil jedes Backups), Bezug auf Ticket oder Projekt |

**Ticket-Status:** `Neu` → `In Klärung` → `Erstgespräch geplant` → `Angebot raus` → `Gewonnen` (→ Projekt) · `Abgesagt` · `Kein Bedarf`

**Projekt-Phasen** (wie auf der Website): `Verstehen` → `Durchdenken` → `Entwickeln` → `Betreuung` · `Abgeschlossen`

## 5. Sortierung eingehender Mails

Nicht jede Mail ist eine Anfrage. Die All-Inkl-Rechnung, Newsletter oder GitHub-Benachrichtigungen dürfen kein Ticket werden.

1. Referenz im Betreff oder `In-Reply-To`/`References` passt zu einer bekannten Mail → **an bestehendes Ticket anhängen**.
2. Absender hat ein offenes Ticket → anhängen.
3. Header `List-Unsubscribe` / `Auto-Submitted` / `Precedence: bulk` oder ein Absender auf der Ignorierliste → **„Kein Ticket“** (bleibt im Postfach und ist im Backend unter „Sonstiges“ sichtbar, mit einem Klick doch zum Ticket machbar).
4. Sonst → **neues Ticket** im Status `Neu`, dem passenden Konto zugeordnet.

Mails bleiben **immer** im Postfach. Das Backend spiegelt nur und löscht nie automatisch. Antworten aus dem Backend gehen über das jeweilige Konto raus und werden in dessen „Gesendet“-Ordner abgelegt.

## 6. Ausbaustufen

### Stufe 1 – „Keine Anfrage geht verloren“
- Login mit 2FA, zwei Nutzer
- Beide Postfächer + Formular → Tickets (Sortierung wie oben)
- Ticketliste: Filter nach Status, Konto, Zuständigkeit, „Mir zugewiesen“, „Unbeantwortet“
- Ticket: Verlauf, Antworten (Konto wählbar), interne Notizen, Textbausteine, Zuweisung, Status
- „Projekt erstellen“: übernimmt Kunde, Verlauf und Erstgespräch-Notiz
- Projektseite: Phase, Notizen (mit Vorlage „Erstgespräch“), Aufgaben, Dateien, Links
- Kundenkartei
- Benachrichtigung bei neuem Ticket (Mail, optional Telegram/Push)

### Stufe 2 – „Weniger Handarbeit, bessere Preise“
- Wiedervorlagen („Angebot seit 7 Tagen offen“)
- Zeiterfassung pro Projekt, Kennzeichen **„kostenlos / Mini-Demo“**
- Angebote als PDF (aus Pure Ice), Leistungsvorlagen
- Rechnungen (aus Pure Ice), Kleinunternehmer-Hinweis automatisch
- Feld „Wie hast du von uns gehört?“ im Website-Formular + Auswertung

### Stufe 3 – „Laufende Einnahmen im Griff“
- Betreuungsübersicht: Kunde → Domain, Hosting, SSL-Ablauf, Wartungsvertrag, letzte Updates, Erinnerungen
- Auswertung: Anfragen/Monat, Quelle, Abschlussquote, Stunden je Projekt, Anteil kostenloser Stunden
- Kundenportal (Status sehen, Inhalte hochladen)

## 7. Bewusst nicht

- **Kein Ersatz fürs Mailprogramm.** Ordner, Spamfilter und Handy bleiben bei All-Inkl/Outlook.
- **Keine Kunden-Passwörter in der Datenbank.** Zugangsdaten liegen in einem gemeinsamen Passwort-Tresor (z. B. Bitwarden), im Projekt steht nur der Verweis.

## 8. Datenschutz und Sicherheit

- 2FA (TOTP) für alle Zugänge, Sitzungen laufen ab, Login-Rate-Limit
- Protokoll: wer hat was geändert
- Nächtliche Backups (aus Pure Ice), wöchentlich per Mail nach außen
- Löschkonzept: abgesagte Tickets ohne Projekt nach 12 Monaten automatisch anonymisieren
- Datenschutzerklärung der Website ergänzen: Anfragen werden in einer Datenbank bei All-Inkl gespeichert
- AV-Vertrag mit All-Inkl (deckt Website, Postfächer und Datenbank ab)

## 9. Offene Punkte

1. Telegram-Push (später)
2. Stufe 2: Wiedervorlage-Erinnerungen per Mail, Zeiterfassung (inkl. „kostenlos/Mini-Demo“), Angebote & Rechnungen aus Pure Ice übernehmen
3. Datenschutzerklärung der Website ergänzen: Formular-Anfragen werden in der Werkbank (All-Inkl, Deutschland) gespeichert, Anonymisierung nach 12 Monaten
