# ROOTELIO – Website

Website von ROOTELIO (rootelio.de). Gebaut mit [Astro](https://astro.build): statische Seiten, plus eine Serverfunktion für das Kontaktformular.

## Entwicklung

```bash
npm install
npm run dev      # http://localhost:4321
npm test         # Tests für die Formular-Validierung
npm run build    # Produktions-Build nach dist/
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
| `src/pages/api/kontakt.ts` | Serverfunktion: prüft und versendet Anfragen per SMTP |
| `scripts/build-logo.mjs` | Erzeugt die Wortmarke als Pfad-SVG |
| `docs/` | Strategie, Sitemap und Texte |

## Kontaktformular

Der Versand läuft über SMTP, also über das normale Postfach der Domain. Es gibt keinen weiteren Drittanbieter. Die Zugangsdaten werden als Umgebungsvariablen beim Hoster hinterlegt (siehe `.env.example`). Lokal ohne SMTP wird die Anfrage nur in der Konsole geloggt. In Produktion ohne SMTP antwortet das Formular mit einer Fehlermeldung, damit keine Anfrage still verloren geht.

Spamschutz: verstecktes Honeypot-Feld, Mindestzeit beim Ausfüllen und ein Link-Limit. Kein Captcha, kein Tracking, keine Cookies.

## Foto einsetzen

Foto als `public/marcel.jpg` ablegen (Hochformat 4:5, mindestens 960 × 1200 px) und in `src/components/Portrait.astro` `photo` auf `'/marcel.jpg'` setzen.
