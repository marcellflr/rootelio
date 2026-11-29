# ROOTELIO – Designsystem (ab 0.3.0)

Grundlage: Apple Human Interface Guidelines (Skill `apple-design`), übersetzt ins Web.

## Befund vorher
Creme-Papier, Serifenschrift (Newsreader) und Salbei-Akzent: gepflegt, aber nah am derzeit häufigsten „generierten“ Look. Kein Dunkelmodus, Seitenleiste nicht ausblendbar.

## Entscheidungen
| Thema | Entscheidung | Grundlage |
|---|---|---|
| Schrift | Systemschrift (SF Pro auf Apple-Geräten, Segoe UI auf Windows). Keine Webfonts. | `typography.md`, `branding.md` („system fonts for body copy“) |
| Farbe | Weiß/Apple-Grau als Flächen, Salbeigrün nur für Aktionen und Auswahl | `branding.md` › „Apply your app’s accent color judiciously“ |
| Glas | Nur auf der Navigation (Website) bzw. mobilen Leiste/Speicherleiste (Werkbank), mit Fallback bei reduzierter Transparenz | `liquid-glass.md` › Layer discipline |
| Dunkelmodus | Automatisch nach System, kein eigener Schalter | `dark-mode.md` › „Avoid offering an app-specific appearance setting“ |
| Signatur | Das Fragezeichen der Hero-Frage in Markenfarbe – die Haltung „Erst verstehen“ | Studio-Entscheidung |
| Werkbank | Seitenleiste mit einheitlichen Liniensymbolen, ausblendbar (⌃⌘S), segmentierte Filter, gruppierte Listen | `sidebars.md`, `lists-and-tables.md` |
| Steuerelemente | Website ≥ 44 px, Werkbank ≥ 28 px | `accessibility.md` › Offer sufficiently sized controls |

## Farben (Kontrast nach WCAG)
| Rolle | Hell | Dunkel |
|---|---|---|
| Text | #1D1D1F auf #FFF – 16,8:1 | #F5F5F7 auf #1C1C1E – 15,6:1 |
| Sekundärtext | #6E6E73 auf #FFF – 5,1:1 (auf #F5F5F7 4,7:1) | #A1A1A6 auf #1C1C1E – 6,6:1 |
| Akzent | #2A6657 auf #FFF – 6,7:1 · Weiß auf Akzent 6,7:1 | #6CC3AD auf #1C1C1E – 8,1:1 · #0A1A14 auf Akzent 8,6:1 |
| Marke (Projekt-Band) | Weiß auf #142B40 – 14,5:1 · #A8D5C8 auf Navy 9,0:1 | – |
| Fehler | #C4302B auf #FFF – 5,5:1 | #FF6961 auf #1C1C1E – 6,0:1 |

## Dateien
- Website: `website/assets/site.css`, `website/assets/site.js`, Vorlagen in `backend/app/site/*.php`
- Werkbank: `backend/public/assets/admin.css`, `admin.js`, Symbole in `icon()` (`backend/app/lib/helpers.php`)
