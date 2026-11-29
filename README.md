# ROOTELIO – Website

Website von ROOTELIO (rootelio.de). Gebaut mit [Astro](https://astro.build) als rein statische Website. Das Kontaktformular läuft über ein kleines PHP-Skript. Gehostet wird bei All-Inkl (Apache + PHP).

## Entwicklung

```bash
npm install
npm run dev      # http://localhost:4321
npm test         # Tests für die Formular-Validierung
npm run build    # Produktions-Build nach dist/ (das wird hochgeladen)
```

## Wo was liegt

| Pfad | Inhalt |
|---|---|
| `src/config/site.ts` | Zentrale Angaben: Name, E-Mail, Adresse, CTA-Texte, Navigation |
| `src/styles/global.css` | Designsystem: Farben, Typografie, Abstände, Buttons |
| `src/pages/` | Eine Datei pro Seite (URL = Dateipfad) |
| `src/components/` | Header, Footer, Kontakt-CTA, Prozess, Pure-Ice-Visual … |
| `src/layouts/ServicePage.astro` | Gemeinsames Layout der drei Leistungsseiten |
| `src/lib/contact.ts` | Validierung + Spamschutz (Browser und Server) |
| `public/api/kontakt.php` | Formular-Empfang auf dem Server: prüft und versendet Anfragen |
| `public/.htaccess` | HTTPS, URLs ohne `.html`, 404, Caching, Sicherheits-Header |
| `scripts/build-logo.mjs` | Erzeugt die Wortmarke als Pfad-SVG |
| `docs/` | Strategie, Sitemap und Texte |

## Kontaktformular

`public/api/kontakt.php` prüft die Eingaben noch einmal auf dem Server (die gleichen Regeln wie `src/lib/contact.ts` im Browser) und verschickt die Anfrage über die `mail()`-Funktion von All-Inkl an `marcel@rootelio.de`. Es wird nichts gespeichert, und kein Drittanbieter ist beteiligt. Funktioniert auch ohne JavaScript.

Spamschutz: verstecktes Honeypot-Feld, Mindestzeit beim Ausfüllen und ein Link-Limit. Kein Captcha, kein Tracking, keine Cookies. Zeilenumbrüche in Name und E-Mail werden entfernt, damit niemand über das Formular Mail-Header einschleusen kann.

> Lokal mit `npm run dev` gibt es kein PHP, das Formular zeigt dort also einen Fehler. Zum Testen lädst du `dist/` auf einen PHP-Server.

## Veröffentlichen bei All-Inkl

1. Im KAS die Domain `rootelio.de` anlegen, SSL (Let's Encrypt) aktivieren und das Postfach `marcel@rootelio.de` anlegen.
2. `npm run build`
3. Den **Inhalt** von `dist/` per SFTP/FTP in das Verzeichnis der Domain hochladen, inklusive der versteckten Datei `.htaccess`.
4. Formular einmal live testen.

## Foto einsetzen

Foto als `public/marcel.jpg` ablegen (Hochformat 4:5, mindestens 960 × 1200 px) und in `src/components/Portrait.astro` `photo` auf `'/marcel.jpg'` setzen.
