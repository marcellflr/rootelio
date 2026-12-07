<?php
declare(strict_types=1);

/**
 * Inhaltsmodell der Website rootelio.de: welche Seiten es gibt, welche Felder sie haben und die Startinhalte.
 * Feldtypen: text · textarea · markup (## Überschrift, - Liste, Leerzeile = Absatz) · image · list (eine Zeile = ein Eintrag)
 *            · repeat (Gruppe mit Unterfeldern, beliebig viele Einträge)
 */
final class SiteSchema
{
    /** @return array<string, array{title:string, path:?string, group:string, fields:array}> */
    public static function pages(): array
    {
        $seo = fn(string $t, string $d) => [
            'seo_title' => ['type' => 'text', 'label' => 'Titel bei Google', 'default' => $t, 'hint' => 'Erscheint im Browser-Tab und in Suchergebnissen. Ideal: 50–60 Zeichen.'],
            'seo_description' => ['type' => 'textarea', 'label' => 'Beschreibung bei Google', 'default' => $d, 'hint' => 'Ideal: 120–155 Zeichen.'],
        ];
        $service = fn(string $name, string $title, string $tagline, string $short, string $forWhom, array $blocks, string $benefit, string $note, string $explTerm, string $explText, string $proof, string $seoT, string $seoD) => [
            'title' => $name, 'path' => null, 'group' => 'Leistungen',
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name des Bereichs', 'default' => $name],
                'tagline' => ['type' => 'text', 'label' => 'Kurzer Satz (Startseite)', 'default' => $tagline],
                'short' => ['type' => 'textarea', 'label' => 'Kurzbeschreibung (Startseite & Übersicht)', 'default' => $short],
                'title' => ['type' => 'text', 'label' => 'Überschrift der Seite', 'default' => $title],
                'for_whom' => ['type' => 'textarea', 'label' => 'Für wen?', 'default' => $forWhom],
                'explainer_term' => ['type' => 'text', 'label' => 'Begriff erklärt (optional)', 'default' => $explTerm],
                'explainer_text' => ['type' => 'textarea', 'label' => 'Erklärung', 'default' => $explText],
                'blocks' => ['type' => 'repeat', 'label' => 'Abschnitte', 'item' => 'Abschnitt', 'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Überschrift'],
                    'items' => ['type' => 'list', 'label' => 'Punkte (eine Zeile pro Punkt)'],
                ], 'default' => $blocks],
                'benefit' => ['type' => 'textarea', 'label' => 'Was du davon hast', 'default' => $benefit],
                'note' => ['type' => 'textarea', 'label' => 'Hinweis (optional)', 'default' => $note],
                'proof' => ['type' => 'text', 'label' => 'Verweis auf Projekt (Text vor dem Link)', 'default' => $proof],
            ] + $seo($seoT, $seoD),
        ];

        return [
            'global' => ['title' => 'Allgemein', 'path' => null, 'group' => 'Website', 'fields' => [
                'claim' => ['type' => 'text', 'label' => 'Claim', 'default' => 'Erst verstehen. Dann entwickeln.'],
                'cta_label' => ['type' => 'text', 'label' => 'Text des Haupt-Buttons', 'default' => 'Lass uns sprechen'],
                'cta_note' => ['type' => 'text', 'label' => 'Hinweis unter dem Button', 'default' => 'Kostenloses Erstgespräch · unverbindlich'],
                'owner' => ['type' => 'text', 'label' => 'Dein Name', 'default' => 'Marcel Löffler'],
                'email' => ['type' => 'text', 'label' => 'E-Mail', 'default' => 'marcel@rootelio.de'],
                'phone' => ['type' => 'text', 'label' => 'Telefon (optional)', 'default' => ''],
                'street' => ['type' => 'text', 'label' => 'Straße', 'default' => 'Birkenstraße 3'],
                'city' => ['type' => 'text', 'label' => 'PLZ und Ort', 'default' => '35685 Dillenburg'],
                'portrait' => ['type' => 'image', 'label' => 'Dein Foto', 'default' => ['src' => '', 'alt' => 'Marcel Löffler'], 'hint' => 'Hochformat, mindestens 800 × 1000 Pixel. Erscheint auf „Über mich“, „Kontakt“ und im Abschluss jeder Seite.'],
                'footer_text' => ['type' => 'text', 'label' => 'Satz im Fußbereich', 'default' => 'Digitalstudio für Websites, Webanwendungen und Automatisierung aus Dillenburg.'],
                'cta_heading' => ['type' => 'text', 'label' => 'Abschluss jeder Seite: Überschrift', 'default' => 'Erzähl mir, was dich gerade aufhält.'],
                'cta_text' => ['type' => 'textarea', 'label' => 'Abschluss jeder Seite: Text', 'default' => 'Du musst noch nicht wissen, welche Lösung du brauchst. Im kostenlosen Erstgespräch schauen wir gemeinsam drauf – unverbindlich und ohne Verkaufsdruck.'],
                'steps' => ['type' => 'repeat', 'label' => 'Arbeitsweise in 4 Schritten', 'item' => 'Schritt', 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Titel'],
                    'short' => ['type' => 'textarea', 'label' => 'Kurz (Startseite)'],
                    'long' => ['type' => 'textarea', 'label' => 'Ausführlich (Arbeitsweise)'],
                ], 'default' => [
                    ['title' => 'Verstehen', 'short' => 'Wir reden über deinen Betrieb, deinen Alltag und deine Ziele. Ich stelle viele Fragen und schlage noch nichts vor.', 'long' => 'Im kostenlosen Erstgespräch geht es um dich und deinen Betrieb, nicht um Technik. Wie läuft ein normaler Arbeitstag? Wo hakt es? Was soll in einem Jahr anders sein? Du brauchst nichts vorzubereiten.'],
                    ['title' => 'Durchdenken', 'short' => 'Ich überlege, was sinnvoll ist und was nicht. Du bekommst einen klaren Vorschlag mit Aufwand und Nutzen – wenn es passt, mit einer kleinen Demo.', 'long' => 'Danach sortiere ich, was ich gehört habe. Du bekommst einen Vorschlag: was ich empfehle, warum, was es kostet und was du dafür bekommst. Wenn es sich anbietet, baue ich dir vorab eine kleine Demo – kostenlos. So siehst du, wie sich die Lösung anfühlt, bevor du dich entscheidest.'],
                    ['title' => 'Entwickeln', 'short' => 'Ich gestalte und entwickle die Lösung. Du siehst Zwischenstände und redest mit, bevor etwas fertig ist.', 'long' => 'Ich gestalte und entwickle Schritt für Schritt. Du siehst Zwischenstände, kannst Feedback geben und weißt jederzeit, wo wir stehen.'],
                    ['title' => 'Weiterentwickeln', 'short' => 'Nach dem Start bin ich nicht weg. Die Lösung wird betreut, angepasst und wächst mit deinem Betrieb.', 'long' => 'Nach dem Start kümmere ich mich um Updates und Sicherheit und bin da, wenn etwas dazukommen soll. Deine Lösung soll nicht nur heute funktionieren.'],
                ]],
            ]],

            'home' => ['title' => 'Startseite', 'path' => '/', 'group' => 'Seiten', 'fields' => [
                'questions' => ['type' => 'list', 'label' => 'Wechselnde Fragen oben (eine pro Zeile)', 'default' => [
                    'Wo verlierst du eigentlich jede Woche Zeit?',
                    'Wie viele Anfragen liegen gerade irgendwo in deinem Postfach?',
                    'Wie oft tippst du dieselben Daten zweimal ab?',
                    'Was würdest du nie wieder von Hand machen wollen?',
                ]],
                'intro' => ['type' => 'textarea', 'label' => 'Satz unter der Frage', 'default' => 'Ich entwickle Websites, Webanwendungen und Automatisierungen – nachdem ich verstanden habe, wie dein Betrieb arbeitet.'],
                'approach_title' => ['type' => 'text', 'label' => 'Ansatz: Überschrift', 'default' => 'Die meisten fangen mit der Lösung an. Ich fange mit deinem Betrieb an.'],
                'approach_text' => ['type' => 'markup', 'label' => 'Ansatz: Text', 'default' => "Bevor ich ein Layout entwerfe oder eine Zeile Code schreibe, will ich verstehen, wie es bei dir läuft. Wie kommen Anfragen rein? Wo wird es hektisch? Was funktioniert schon gut? Erst danach entscheiden wir, was wirklich gebraucht wird.\n\nManchmal ist das eine neue Website. Manchmal ein eigenes Werkzeug. Und manchmal reicht eine kleine Änderung an der richtigen Stelle."],
                'pains_title' => ['type' => 'text', 'label' => 'Herausforderungen: Überschrift', 'default' => 'Kommt dir das bekannt vor?'],
                'pains' => ['type' => 'list', 'label' => 'Herausforderungen (eine pro Zeile)', 'default' => [
                    'Anfragen kommen per Mail, Telefon und WhatsApp – und den Überblick hat keiner so richtig.',
                    'Jedes Angebot wird in Word oder Excel neu zusammengebaut.',
                    'Deine Website ist in die Jahre gekommen, und du schickst Leute lieber nicht hin.',
                    'Dieselben Daten werden an drei Stellen eingetippt.',
                    'Du weißt, dass es einfacher gehen müsste. Nur nicht, wie.',
                ]],
                'pains_close' => ['type' => 'text', 'label' => 'Herausforderungen: Schluss', 'default' => 'Genau dafür ist das Erstgespräch da. Du musst noch nicht wissen, welche Lösung du brauchst.'],
                'demos_title' => ['type' => 'text', 'label' => 'Demos: Überschrift', 'default' => 'Erst sehen. Dann entscheiden.'],
                'demos_intro' => ['type' => 'textarea', 'label' => 'Demos: Einleitung', 'default' => 'Statt Folien und Fachbegriffen bekommst du eine klickbare Demo für deinen Betrieb – kostenlos, bevor du dich für irgendetwas entscheidest. Drei Beispiele aus der Region:'],
                'demos' => ['type' => 'repeat', 'label' => 'Demo-Beispiele (ohne Namen der Betriebe)', 'item' => 'Beispiel', 'fields' => [
                    'trade' => ['type' => 'text', 'label' => 'Branche'],
                    'title' => ['type' => 'text', 'label' => 'Überschrift'],
                    'text' => ['type' => 'textarea', 'label' => 'Text'],
                    'points' => ['type' => 'list', 'label' => 'Was die Demo zeigt (eine Zeile pro Punkt)'],
                ], 'default' => [
                    ['trade' => 'Schornsteinfeger', 'title' => 'Termine ohne Telefon-Ping-Pong', 'text' => 'Kunden fragen Kehrtermin, Messung oder Energieberatung online an. Im Büro steht alles sortiert – mit Feuerstätte und Wunschzeitraum.', 'points' => ['Anfrage in zwei Minuten am Handy', 'Termin mit einem Klick vorschlagen', 'Ohne Cookie-Banner']],
                    ['trade' => 'Dachdecker', 'title' => 'Sturmschaden mit Fotos melden', 'text' => 'Notfälle landen automatisch ganz oben – mit Fotos, Dachart und Dringlichkeit. Der Betrieb weiß vor der Anfahrt, was ihn erwartet.', 'points' => ['Notfälle zuerst', 'Fotos direkt vom Handy', 'Einsatz in einem Klick ankündigen']],
                    ['trade' => 'Gerüstbau', 'title' => 'Maße rein, Fläche raus', 'text' => 'Kunden geben Länge, Höhe und Standzeit an. Die Gerüstfläche wird automatisch berechnet – das Angebot steht schneller.', 'points' => ['Fläche automatisch berechnet', 'Hinweis auf Genehmigung für den Gehweg', 'Verleih als eigener Weg']],
                ]],
                'demos_note' => ['type' => 'text', 'label' => 'Demos: Hinweis', 'default' => 'Namen und Details der Betriebe bleiben vertraulich. Demos sind nicht öffentlich und nicht bei Google zu finden.'],
                'services_title' => ['type' => 'text', 'label' => 'Leistungen: Überschrift', 'default' => 'Was daraus entstehen kann'],
                'services_intro' => ['type' => 'textarea', 'label' => 'Leistungen: Einleitung', 'default' => 'Die Lösung ergibt sich aus dem, was du brauchst – nicht aus dem, was ich gerade gern verkaufen würde. Meistens landet sie in einem dieser drei Bereiche.'],
                'after' => ['type' => 'text', 'label' => 'Satz nach den Leistungen', 'default' => 'Und nach dem Start? Bleibe ich dein Ansprechpartner – für Wartung, Updates und alles, was dazukommt.'],
                'process_title' => ['type' => 'text', 'label' => 'Arbeitsweise: Überschrift', 'default' => 'So arbeite ich'],
                'reasons_title' => ['type' => 'text', 'label' => 'Gründe: Überschrift', 'default' => 'Warum mit mir?'],
                'reasons' => ['type' => 'repeat', 'label' => 'Gründe', 'item' => 'Grund', 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Kurz'], 'text' => ['type' => 'textarea', 'label' => 'Erklärung'],
                ], 'default' => [
                    ['title' => 'Ein Ansprechpartner.', 'text' => 'Von der ersten Frage bis nach dem Start redest du mit der Person, die es auch baut. Keine Weitergabe, kein Ticketsystem.'],
                    ['title' => 'Ehrliche Einschätzung.', 'text' => 'Wenn du etwas nicht brauchst, sage ich dir das. Auch wenn das ein kleineres Projekt bedeutet.'],
                    ['title' => 'Nicht von der Stange.', 'text' => 'Keine Pakete, in die dein Betrieb hineinpassen muss. Die Lösung passt sich dir an.'],
                    ['title' => 'Verständlich.', 'text' => 'Ich erkläre, was ich tue – ohne Begriffe, die du erst nachschlagen musst.'],
                ]],
            ] + $seo('ROOTELIO – Websites, Webanwendungen & Automatisierung', 'Persönliches Digitalstudio aus Dillenburg: Websites, Webanwendungen und Automatisierungen, die zu deinem Betrieb passen. Erstgespräch kostenlos.')],

            'leistungen' => ['title' => 'Leistungen (Übersicht)', 'path' => '/leistungen', 'group' => 'Leistungen', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Was ich entwickle – und warum es mit einem Gespräch anfängt'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Du musst dich hier für nichts entscheiden. Die Bereiche unten zeigen, was möglich ist. Was davon für dich sinnvoll ist, finden wir zusammen heraus.'],
                'start_title' => ['type' => 'text', 'label' => 'Am Anfang: Überschrift', 'default' => 'Am Anfang: das Erstgespräch'],
                'start_text' => ['type' => 'textarea', 'label' => 'Am Anfang: Text', 'default' => 'Kostenlos und unverbindlich. Du erzählst, wie dein Betrieb arbeitet und was dich aufhält. Ich höre zu, frage nach und sage dir danach ehrlich, ob und wie ich helfen kann.'],
                'care_title' => ['type' => 'text', 'label' => 'Danach: Überschrift', 'default' => 'Danach: Betreuung & Weiterentwicklung'],
                'care_text' => ['type' => 'textarea', 'label' => 'Danach: Text', 'default' => 'Updates, Sicherheit, kleine Änderungen, neue Funktionen. Damit deine Lösung auch in zwei Jahren noch passt.'],
                'packages_title' => ['type' => 'text', 'label' => 'Pakete: Überschrift', 'default' => 'Zum Einstieg: zwei Pakete'],
                'packages_lead' => ['type' => 'textarea', 'label' => 'Pakete: Einleitung', 'default' => 'Wenn du schon ungefähr weißt, wo es hakt: Diese beiden Pakete sind der häufigste Startpunkt. Den genauen Umfang und einen Festpreis legen wir nach dem Erstgespräch gemeinsam fest.'],
                'packages' => ['type' => 'repeat', 'label' => 'Pakete', 'item' => 'Paket', 'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name'],
                    'for_whom' => ['type' => 'textarea', 'label' => 'Für wen?'],
                    'items' => ['type' => 'list', 'label' => 'Was drin ist (eine Zeile pro Punkt)'],
                    'price' => ['type' => 'text', 'label' => 'Preis-Hinweis auf der Website', 'hint' => 'z. B. „Festpreis nach dem Erstgespräch“ oder „ab 1.490 €“'],
                    'offer_price' => ['type' => 'text', 'label' => 'Richtpreis für Angebote (nur intern, erscheint nicht auf der Website)'],
                ], 'default' => [
                    ['name' => 'Anfragen-Ordnung', 'for_whom' => 'Für Betriebe, bei denen Anfragen per Telefon, Mail und WhatsApp reinkommen – und im Alltag untergehen.',
                        'items' => ['Alle Anfragen an einem Ort, mit klarem Status: neu, in Arbeit, Angebot raus, erledigt', 'Ein Anfrageformular, das die wichtigen Infos gleich mit abfragt', 'Automatische Eingangsbestätigung für deine Kunden', 'Angebote mit wenigen Klicks als PDF', 'Einweisung für dich und dein Team'],
                        'price' => 'Festpreis – nach dem Erstgespräch und einer kostenlosen Mini-Demo', 'offer_price' => ''],
                    ['name' => 'Betreuung', 'for_whom' => 'Für alle, die nach dem Start einen festen Ansprechpartner wollen, statt sich selbst um die Technik zu kümmern.',
                        'items' => ['Updates und Sicherheit', 'Backups im Blick', 'Kleine Änderungen und Anpassungen', 'Ein Ansprechpartner, der dein System kennt', 'Weiterentwicklung, wenn dein Betrieb wächst'],
                        'price' => 'Monatliche Pauschale – je nach Umfang', 'offer_price' => ''],
                ]],
            ] + $seo('Leistungen – Websites, Webanwendungen & Automatisierung | ROOTELIO', 'Websites, die Anfragen bringen. Werkzeuge, die zu deinen Abläufen passen. Automatisierungen, die Routinearbeit abnehmen. Am Anfang steht immer das Gespräch.')],

            'websites' => $service('Websites', 'Websites, die nicht nur da sind, sondern arbeiten.', 'Gefunden werden. Verstanden werden. Angefragt werden.',
                'Eine Website, die nicht nur gut aussieht, sondern erklärt, was du machst, Vertrauen schafft und Besucher zu einer Anfrage führt.',
                'Für Betriebe, die gar keine Website haben, eine veraltete – oder eine, die zwar existiert, aus der aber nie eine Anfrage kommt.',
                [['heading' => 'Was oft schiefläuft', 'items' => ['Besucher verstehen nicht in ein paar Sekunden, was du anbietest.', 'Auf dem Handy ist die Seite kaum benutzbar.', 'Bei Google taucht sie nicht auf.', 'Wer anfragen will, findet kein vernünftiges Formular – oder nur eine E-Mail-Adresse.']],
                 ['heading' => 'Was ich baue', 'items' => ['Unternehmenswebsites und Landingpages', 'Seiten für einzelne Leistungen oder Anlässe', 'Anfrageformulare, die genau die Infos abfragen, die du brauchst', 'FAQ-Bereiche, die wiederkehrende Fragen vorab beantworten', 'Saubere technische Grundlage für Google (SEO) – damit dich die richtigen Leute finden', 'Pflege und Weiterentwicklung nach dem Start']]],
                'Eine Website, auf die du Leute gern schickst. Anfragen, die schon die wichtigsten Infos enthalten. Und weniger Telefonate, in denen du dieselben Fragen beantwortest.',
                'Gestaltet und entwickelt für dich – kein Baukasten-Template, das du dir mit hundert anderen teilst.', '', '', 'Ein Beispiel:',
                'Websites für Betriebe und Selbstständige | ROOTELIO', 'Individuell gestaltete Websites, die erklären, was du machst, Vertrauen schaffen und zu Anfragen führen. Schnell, mobil, ohne Baukasten.'),

            'webanwendungen' => $service('Webanwendungen', 'Werkzeuge, die so arbeiten wie dein Betrieb.', 'Werkzeuge, die so arbeiten wie dein Betrieb.',
                'Wenn Excel und Postfach an ihre Grenzen kommen: Anfrageverwaltung, Kundenportale, Angebotsgeneratoren oder Buchungssysteme – gebaut für genau deine Abläufe.',
                'Für Betriebe, deren Alltag in Excel-Tabellen, Mailordnern und Notizzetteln steckt – und bei denen das langsam nicht mehr reicht.',
                [['heading' => 'Typische Situationen', 'items' => ['Anfragen gehen unter, weil sie in verschiedenen Postfächern liegen.', 'Niemand weiß auf Anhieb, welches Angebot schon raus ist und welches noch fehlt.', 'Standardsoftware kann zu viel, das du nicht brauchst – und nicht das, was du brauchst.']],
                 ['heading' => 'Was möglich ist', 'items' => ['Anfrageverwaltung mit Status: neu, Angebot raus, gebucht', 'Angebotsgeneratoren mit automatischer PDF-Erstellung', 'Buchungs- und Terminsysteme', 'Kundenportale', 'Verwaltungsoberflächen und Übersichtsseiten mit den wichtigsten Zahlen und Aufgaben', 'Datenbankanwendungen für alles, was bisher in Tabellen lebt']]],
                'Alles an einem Ort, für alle Beteiligten nachvollziehbar. Weniger Suchen, weniger Doppelarbeit, weniger „Hast du dem eigentlich schon geantwortet?“.',
                '', 'Webanwendung', 'Ein Programm, das im Browser läuft. Du musst nichts installieren und kannst vom Büro, vom Handy oder von unterwegs darauf zugreifen.', 'Wie das aussehen kann, zeigt das Projekt',
                'Webanwendungen & individuelle Software für Betriebe | ROOTELIO', 'Wenn Excel und Postfach nicht mehr reichen: Anfrageverwaltung, Angebotsgeneratoren, Buchungssysteme und Kundenportale – gebaut für deine Abläufe.'),

            'automatisierung' => $service('Automatisierung', 'Was sich wiederholt, muss niemand mehr von Hand machen.', 'Was sich wiederholt, muss niemand mehr von Hand machen.',
                'Bestätigungsmails, Angebots-PDFs, Daten, die von selbst dort landen, wo sie hingehören. Wiederkehrende Aufgaben laufen im Hintergrund – zuverlässig und nachvollziehbar.',
                'Für alle, die jede Woche dieselben Handgriffe machen: Daten abtippen, Standardmails schreiben, Dokumente zusammenkopieren.',
                [['heading' => 'Beispiele', 'items' => ['Eine Anfrage kommt rein, und der Kunde bekommt sofort eine Bestätigung.', 'Aus den Angaben im Formular entsteht automatisch ein Angebot als PDF.', 'Daten aus einem System landen automatisch im nächsten – ohne Abtippen.', 'Papierformulare werden zu digitalen Formularen, die direkt weiterverarbeitet werden.']]],
                'Weniger Routinearbeit, weniger Tippfehler und schnellere Reaktionen für deine Kunden. Wie viel Zeit sich sparen lässt, hängt vom Ablauf ab – das schauen wir uns im Erstgespräch konkret an.',
                'Nicht alles, was sich automatisieren lässt, sollte auch automatisiert werden. Manche Dinge macht man besser weiter von Hand – das sage ich dir dann auch.',
                'Schnittstelle', 'Eine Schnittstelle verbindet zwei Programme, damit sie Daten austauschen können – wie ein Übersetzer zwischen zwei Systemen.', 'Automatische PDF-Angebote im Einsatz:',
                'Automatisierung & Digitalisierung von Abläufen | ROOTELIO', 'Bestätigungsmails, Angebote, Datenübertragung: Wiederkehrende Aufgaben automatisieren, damit mehr Zeit für die eigentliche Arbeit bleibt.'),

            'arbeitsweise' => ['title' => 'Arbeitsweise', 'path' => '/arbeitsweise', 'group' => 'Seiten', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Erst verstehen. Dann entwickeln.'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Gute Lösungen beginnen mit den richtigen Fragen. Deshalb sieht meine Arbeit am Anfang weniger nach Technik aus und mehr nach einem guten Gespräch.'],
                'meeting_title' => ['type' => 'text', 'label' => 'Erstgespräch: Überschrift', 'default' => 'Was im Erstgespräch passiert'],
                'meeting_text' => ['type' => 'textarea', 'label' => 'Erstgespräch: Text', 'default' => 'Wir sprechen etwa 30 Minuten – am Telefon, per Video oder vor Ort, wie es dir lieber ist. Du erzählst, ich frage nach. Am Ende sage ich dir ehrlich, ob ich helfen kann und wie das aussehen könnte.'],
                'facts' => ['type' => 'repeat', 'label' => 'Eckdaten', 'item' => 'Eckdatum', 'fields' => ['label' => ['type' => 'text', 'label' => 'Bezeichnung'], 'value' => ['type' => 'text', 'label' => 'Wert']], 'default' => [
                    ['label' => 'Dauer', 'value' => 'etwa 30 Minuten'], ['label' => 'Wo', 'value' => 'Telefon, Video oder vor Ort'], ['label' => 'Kosten', 'value' => 'keine'],
                    ['label' => 'Vorbereitung', 'value' => 'keine nötig'], ['label' => 'Danach', 'value' => 'ein ehrlicher Vorschlag – und wenn es passt, eine kleine Demo'],
                ]],
                'faq' => ['type' => 'repeat', 'label' => 'Häufige Fragen', 'item' => 'Frage', 'fields' => ['q' => ['type' => 'text', 'label' => 'Frage'], 'a' => ['type' => 'textarea', 'label' => 'Antwort']], 'default' => [
                    ['q' => 'Was kostet eine Website oder Anwendung?', 'a' => 'Das hängt davon ab, was gebraucht wird – deshalb gibt es keine Pakete. Nach dem Erstgespräch bekommst du ein nachvollziehbares Angebot, in dem steht, was es kostet und was du dafür bekommst.'],
                    ['q' => 'Was kostet das Erstgespräch?', 'a' => 'Nichts. Das Erstgespräch ist kostenlos und verpflichtet dich zu nichts. Wenn es sich anbietet, baue ich dir danach sogar eine kleine Demo – ebenfalls kostenlos.'],
                    ['q' => 'Muss ich mich mit Technik auskennen?', 'a' => 'Nein. Du kennst deinen Betrieb, ich kümmere mich um die Technik. Ich erkläre alles so, dass du gute Entscheidungen treffen kannst.'],
                    ['q' => 'Ich weiß noch gar nicht genau, was ich brauche. Ist das ein Problem?', 'a' => 'Im Gegenteil. Genau dafür ist das Erstgespräch da.'],
                    ['q' => 'Ist mein Betrieb zu klein dafür?', 'a' => 'Nein. Viele sinnvolle Lösungen sind klein. Entscheidend ist, ob sie dir im Alltag etwas bringen.'],
                    ['q' => 'Wie lange dauert ein Projekt?', 'a' => 'Eine Website ist meist schneller fertig als eine individuelle Anwendung. Einen realistischen Zeitplan bekommst du zusammen mit dem Angebot.'],
                    ['q' => 'Was passiert nach dem Start?', 'a' => 'Ich bleibe dein Ansprechpartner – für Wartung, Updates und Erweiterungen. Wie die Betreuung genau aussieht, legen wir gemeinsam fest, passend zu deinem Projekt.'],
                ]],
            ] + $seo('Arbeitsweise – Erst verstehen. Dann entwickeln. | ROOTELIO', 'Kostenloses Erstgespräch, klare Vorschläge, verständliche Angebote und eine persönliche Betreuung nach dem Start. So arbeite ich.')],

            'projekte' => ['title' => 'Projekte (Übersicht)', 'path' => '/projekte', 'group' => 'Projekte', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Projekte'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Hinter jedem Projekt steht ein Betrieb mit eigenen Abläufen. Deshalb zeige ich nicht nur Screenshots, sondern erzähle, wie die Lösung entstanden ist.'],
                'more' => ['type' => 'text', 'label' => 'Hinweis unten', 'default' => 'Weitere Projekte folgen.'],
            ] + $seo('Projekte | ROOTELIO', 'Ausgewählte Projekte von ROOTELIO – und die Geschichte dahinter: Ausgangslage, Lösung und was sich verändert hat.')],

            'pure-ice-24' => ['title' => 'Projekt: Pure Ice 24', 'path' => '/projekte/pure-ice-24', 'group' => 'Projekte', 'fields' => [
                'name' => ['type' => 'text', 'label' => 'Projektname', 'default' => 'Pure Ice 24'],
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Pure Ice 24: von Excel und Postfach zum eigenen System'],
                'teaser' => ['type' => 'textarea', 'label' => 'Kurztext (Startseite & Übersicht)', 'default' => 'Pure Ice 24 hat Anfragen lange mit Excel und einem normalen Mailprogramm verwaltet. Das Ziel: mit der Marke wachsen, ohne sich selbst um die Technik kümmern zu müssen. Entstanden ist eine Website mit eigenem Verwaltungsbereich – von der Anfrage über das Angebot bis zur Buchung.'],
                'chips' => ['type' => 'list', 'label' => 'Stichworte', 'default' => ['Website', 'Event-Anfragen', 'Angebote als PDF', 'Verwaltungsbereich']],
                'client' => ['type' => 'text', 'label' => 'Kunde', 'default' => 'Pure Ice 24 – Eis für Events und Eisautomaten'],
                'services' => ['type' => 'text', 'label' => 'Leistungen', 'default' => 'Website, Webanwendung, Automatisierung'],
                'live_url' => ['type' => 'text', 'label' => 'Live-Adresse', 'default' => 'https://pure-ice24.de'],
                'image' => ['type' => 'image', 'label' => 'Bild / Screenshot', 'default' => ['src' => '/assets/referenzen/pure-ice-24.webp', 'alt' => 'Website von Pure Ice 24 und dahinter der Verwaltungsbereich mit der Anfragenübersicht'], 'hint' => 'Querformat, z. B. ein Screenshot. Ohne Bild erscheint eine schematische Darstellung.'],
                'gallery_title' => ['type' => 'text', 'label' => 'Einblicke: Überschrift', 'default' => 'Einblicke'],
                'gallery' => ['type' => 'repeat', 'label' => 'Einblicke (Screenshots)', 'item' => 'Bild', 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Bild'],
                    'caption' => ['type' => 'text', 'label' => 'Bildunterschrift'],
                ], 'default' => [
                    ['image' => ['src' => '/assets/referenzen/pure-ice-24-website.webp', 'alt' => 'Startseite von pure-ice24.de'], 'caption' => 'Die Website: klar, was es gibt – und ein Weg zur Anfrage.'],
                    ['image' => ['src' => '/assets/referenzen/pure-ice-24-anfrageformular.webp', 'alt' => 'Anfrageformular mit Anlass, Datum, Gästezahl und Preisschätzung'], 'caption' => 'Das Anfrageformular fragt alles ab, was fürs Angebot nötig ist – und zeigt direkt eine Preisschätzung.'],
                    ['image' => ['src' => '/assets/referenzen/pure-ice-24-anfragen.webp', 'alt' => 'Anfragenübersicht im Verwaltungsbereich mit Status'], 'caption' => 'Alle Anfragen an einem Ort, mit Status statt Postfach-Chaos.'],
                    ['image' => ['src' => '/assets/referenzen/pure-ice-24-anfrage.webp', 'alt' => 'Eine Anfrage im Detail mit allen Angaben zum Event'], 'caption' => 'Jede Anfrage mit allen Angaben, Verlauf und Antwort direkt aus dem System.'],
                    ['image' => ['src' => '/assets/referenzen/pure-ice-24-angebot.webp', 'alt' => 'Angebotsliste und ein automatisch erzeugtes Angebot als PDF'], 'caption' => 'Angebote entstehen aus der Anfrage – als PDF mit Link zur Online-Annahme.'],
                ]],
                'gallery_note' => ['type' => 'text', 'label' => 'Hinweis unter den Bildern', 'default' => 'Screenshots mit Beispieldaten – echte Kundendaten zeige ich nicht.'],
                'sections' => ['type' => 'repeat', 'label' => 'Die Geschichte', 'item' => 'Abschnitt', 'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Kleine Überschrift'], 'heading' => ['type' => 'text', 'label' => 'Überschrift'], 'text' => ['type' => 'markup', 'label' => 'Text'],
                ], 'default' => [
                    ['eyebrow' => 'Ausgangslage', 'heading' => 'Excel, Mailprogramm und viel Nachhalten', 'text' => 'Anfragen kamen per Mail, Angebote und Übersichten entstanden in Excel. Das funktioniert eine Weile. Aber je mehr Anfragen kommen, desto mehr Zeit geht für Suchen, Abtippen und Nachhalten drauf.'],
                    ['eyebrow' => 'Ziel', 'heading' => 'Wachsen, ohne sich um Technik zu kümmern', 'text' => 'Pure Ice 24 wollte als Marke wachsen – ohne sich selbst um die Technik kümmern zu müssen. Gesucht war also nicht nur eine Website, sondern ein Ablauf, der im Hintergrund zuverlässig mitläuft.'],
                    ['eyebrow' => 'Lösung', 'heading' => 'Eine Website – und darunter ein System', 'text' => 'Nach außen zeigt die Website, was Pure Ice 24 anbietet. Darunter liegt ein Verwaltungsbereich, in dem jede Anfrage vom ersten Kontakt bis zur Buchung nachvollziehbar bleibt.'],
                ]],
                'surface' => ['type' => 'list', 'label' => 'Was Besucher sehen', 'default' => ['Unternehmenswebsite mit Sortenübersicht', 'Eigene Seiten für Anlässe wie Hochzeiten und Firmenfeiern', 'Seite für die Eisautomaten', 'FAQ-Bereich für die häufigsten Fragen', 'Event-Anfrageformular, das die wichtigen Infos direkt abfragt']],
                'below' => ['type' => 'list', 'label' => 'Was im Hintergrund läuft', 'default' => ['Anfrageverwaltung an einem Ort statt im Postfach', 'Ablauf von der Anfrage über das Angebot bis zur Buchung', 'Automatische Erstellung von Angeboten als PDF', 'Administrationsbereich zur Pflege']],
                'result_title' => ['type' => 'text', 'label' => 'Ergebnis: Überschrift', 'default' => 'Was sich verändert hat'],
                'result_text' => ['type' => 'markup', 'label' => 'Ergebnis: Text', 'default' => 'Anfragen landen nicht mehr verstreut im Postfach, sondern strukturiert an einem Ort. Angebote müssen nicht mehr von Hand gebaut werden. Und der Status jeder Anfrage ist auf einen Blick sichtbar.'],
            ] + $seo('Pure Ice 24 – Website mit Anfrage- und Angebotsverwaltung | ROOTELIO', 'Von Excel und Mailprogramm zum eigenen System: Website, Event-Anfragen, automatische PDF-Angebote und Verwaltungsbereich für Pure Ice 24.')],

            'ueber-mich' => ['title' => 'Über mich', 'path' => '/ueber-mich', 'group' => 'Seiten', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Hi, ich bin Marcel.'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Hinter ROOTELIO steckt keine Agentur mit Großraumbüro, sondern ich. Das heißt: Du hast von der ersten Frage bis lange nach dem Start einen festen Ansprechpartner – und zwar die Person, die deine Lösung auch entwickelt.'],
                'text' => ['type' => 'markup', 'label' => 'Text', 'default' => 'Ich sitze in Dillenburg und arbeite vor allem mit Betrieben aus dem Lahn-Dill-Kreis und der Umgebung – vor Ort, am Telefon oder per Video.'],
                'attitude_title' => ['type' => 'text', 'label' => 'Haltung: Überschrift', 'default' => 'Erst zuhören, dann bauen'],
                'attitude_text' => ['type' => 'markup', 'label' => 'Haltung: Text', 'default' => 'Eine digitale Lösung ist nur so gut, wie sie in den Alltag der Menschen passt, die sie jeden Tag benutzen. Deshalb fange ich nicht mit der Technik an, sondern mit deinem Betrieb.'],
                'principles_title' => ['type' => 'text', 'label' => 'Grundsätze: Überschrift', 'default' => 'Woran ich mich halte'],
                'principles' => ['type' => 'list', 'label' => 'Grundsätze (einer pro Zeile)', 'default' => ['Ich sage dir ehrlich, wenn du etwas nicht brauchst.', 'Ich erkläre Technik so, dass du mitentscheiden kannst.', 'Ich baue Lösungen, die man auch in ein paar Jahren noch erweitern kann.', 'Ich bin erreichbar – auch nach dem Projekt.']],
            ] + $seo('Über mich – die Person hinter ROOTELIO', 'ROOTELIO ist ein persönlich geführtes Digitalstudio aus Dillenburg. Hier erfährst du, wer dahintersteckt und wie ich arbeite.')],

            'kontakt' => ['title' => 'Kontakt', 'path' => '/kontakt', 'group' => 'Seiten', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Lass uns sprechen.'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Du musst noch nicht wissen, welche Lösung du brauchst. Erzähl einfach, was dich beschäftigt. Ich melde mich innerhalb von zwei Werktagen bei dir, und wir finden einen Termin für ein kostenloses Erstgespräch.'],
                'message_placeholder' => ['type' => 'text', 'label' => 'Beispieltext im Nachrichtenfeld', 'default' => 'Zum Beispiel: Wir bekommen viele Anfragen per Mail und verlieren langsam den Überblick.'],
                'topics' => ['type' => 'list', 'label' => 'Auswahl „Worum geht’s?“', 'default' => ['Website', 'Webanwendung / eigenes Werkzeug', 'Automatisierung', 'Weiß ich noch nicht']],
                'thanks_title' => ['type' => 'text', 'label' => 'Danke-Seite: Überschrift', 'default' => 'Danke, deine Nachricht ist angekommen.'],
                'thanks_text' => ['type' => 'textarea', 'label' => 'Danke-Seite: Text', 'default' => 'Ich lese sie mir in Ruhe durch und melde mich innerhalb von zwei Werktagen bei dir. Bis dahin musst du nichts weiter tun.'],
            ] + $seo('Kontakt – kostenloses Erstgespräch | ROOTELIO', 'Du musst noch nicht wissen, welche Lösung du brauchst. Erzähl einfach, was dich beschäftigt – das Erstgespräch ist kostenlos und unverbindlich.')],

            'termin' => ['title' => 'Termin buchen', 'path' => '/termin', 'group' => 'Seiten', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Überschrift', 'default' => 'Such dir einen Termin aus.'],
                'lead' => ['type' => 'textarea', 'label' => 'Einleitung', 'default' => 'Im kostenlosen Erstgespräch erzählst du, wie dein Betrieb arbeitet und was dich aufhält. Ich höre zu, frage nach und sage dir danach ehrlich, ob und wie ich helfen kann. Etwa 30 Minuten, unverbindlich – am Telefon, per Video oder bei dir vor Ort.'],
                'empty_text' => ['type' => 'textarea', 'label' => 'Wenn gerade kein Termin frei ist', 'default' => 'Gerade ist online kein Termin frei. Schreib mir kurz über das Kontaktformular – ich melde mich innerhalb von zwei Werktagen mit Terminvorschlägen.'],
                'message_placeholder' => ['type' => 'text', 'label' => 'Beispieltext im Nachrichtenfeld', 'default' => 'Optional: Worum geht es ungefähr? Zum Beispiel: Unsere Aufträge laufen über Excel und Zettel.'],
                'success_title' => ['type' => 'text', 'label' => 'Nach der Buchung: Überschrift', 'default' => 'Gebucht – ich freu mich auf unser Gespräch.'],
                'success_text' => ['type' => 'textarea', 'label' => 'Nach der Buchung: Text', 'default' => 'Du bekommst gleich eine Bestätigung per Mail, mit dem Termin für deinen Kalender und einem Link, falls du absagen musst. Vorbereiten musst du nichts.'],
            ] + $seo('Termin buchen – kostenloses Erstgespräch | ROOTELIO', 'Buch dir direkt einen Termin für ein kostenloses, unverbindliches Erstgespräch – am Telefon, per Video oder vor Ort im Lahn-Dill-Kreis.')],

            'impressum' => ['title' => 'Impressum', 'path' => '/impressum', 'group' => 'Rechtliches', 'fields' => [
                'body' => ['type' => 'markup', 'label' => 'Text', 'rows' => 18, 'default' => "## Angaben gemäß § 5 DDG\nMarcel Löffler\nROOTELIO\nBirkenstraße 3\n35685 Dillenburg\n\n## Kontakt\nE-Mail: marcel@rootelio.de\nKontaktformular: https://rootelio.de/kontakt\n\n## Umsatzsteuer\nKleinunternehmer im Sinne von § 19 UStG. Es wird keine Umsatzsteuer ausgewiesen.\n\n## Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV\nMarcel Löffler, Birkenstraße 3, 35685 Dillenburg"],
            ] + $seo('Impressum | ROOTELIO', 'Impressum von ROOTELIO – Angaben gemäß § 5 DDG.')],

            'datenschutz' => ['title' => 'Datenschutz', 'path' => '/datenschutz', 'group' => 'Rechtliches', 'fields' => [
                'body' => ['type' => 'markup', 'label' => 'Text', 'rows' => 30, 'default' => self::privacyDefault()],
            ] + $seo('Datenschutzerklärung | ROOTELIO', 'Wie ROOTELIO mit personenbezogenen Daten umgeht: Hosting, Kontaktformular, keine Tracking-Cookies.')],
        ];
    }

    /** Defaults einer Seite als einfaches Array */
    public static function defaults(string $page): array
    {
        $out = [];
        foreach (self::pages()[$page]['fields'] ?? [] as $k => $f) $out[$k] = $f['default'] ?? ($f['type'] === 'list' || $f['type'] === 'repeat' ? [] : '');
        return $out;
    }

    private static function privacyDefault(): string
    {
        return "## Kurz gesagt\n- Diese Website verwendet kein Tracking, keine Analyse-Tools und keine Werbe-Cookies.\n- Es werden keine Schriften oder Skripte von fremden Servern geladen.\n- Daten aus dem Kontaktformular nutze ich nur, um deine Anfrage zu beantworten.\n\n"
            . "## 1. Verantwortlicher\nMarcel Löffler, ROOTELIO\nBirkenstraße 3, 35685 Dillenburg\nE-Mail: marcel@rootelio.de\n\n"
            . "## 2. Hosting und Server-Logfiles\nDiese Website wird gehostet bei ALL-INKL.COM – Neue Medien Münnich, Inhaber René Münnich, Hauptstraße 68, 02742 Friedersdorf. Die Server stehen in Deutschland. Beim Aufruf der Website verarbeitet der Hoster automatisch Daten, die dein Browser übermittelt: IP-Adresse, Datum und Uhrzeit, aufgerufene Seite, Referrer-URL, Browser und Betriebssystem. Das ist technisch nötig, um die Website auszuliefern und vor Angriffen zu schützen.\n\nRechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO (berechtigtes Interesse an einem sicheren und funktionsfähigen Betrieb). Mit dem Hoster besteht ein Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO. Die Logfiles werden vom Hoster nach kurzer Zeit automatisch gelöscht.\n\n"
            . "## 3. Kontaktformular und E-Mail\nWenn du mir über das Kontaktformular oder per E-Mail schreibst, verarbeite ich die Angaben, die du machst: Name, E-Mail-Adresse, Nachricht sowie freiwillig Unternehmen, Telefonnummer und Thema. Ich nutze sie ausschließlich, um deine Anfrage zu beantworten und ein mögliches Projekt vorzubereiten.\n\nRechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO (Anbahnung eines Vertrags) bzw. Art. 6 Abs. 1 lit. f DSGVO (berechtigtes Interesse an der Beantwortung von Anfragen).\n\nAnfragen aus dem Formular und E-Mails an meine Postfächer werden in einem internen Anfragesystem gespeichert, damit keine Anfrage verloren geht und der Verlauf nachvollziehbar bleibt. Das System läuft auf meinem Webspace bei ALL-INKL.COM in Deutschland; Website, Postfächer und Datenbank liegen beim selben Hoster, es ist kein weiterer Dienstleister beteiligt. Zugriff haben nur ich und – soweit für die Bearbeitung nötig – Personen, die mich bei einem Projekt unterstützen. Der Zugang ist mit Passwort und zweitem Faktor geschützt.\n\nKommt keine Zusammenarbeit zustande, werden deine Angaben spätestens 12 Monate nach dem letzten Kontakt automatisch anonymisiert. Entsteht ein Projekt, bewahre ich die Daten so lange auf, wie es für das Projekt und gesetzliche Aufbewahrungspflichten (z. B. für geschäftliche Korrespondenz und Rechnungen) nötig ist.\n\nZum Schutz vor Spam enthält das Formular ein unsichtbares Feld und prüft, wie schnell es abgeschickt wird. Dafür werden keine zusätzlichen personenbezogenen Daten gespeichert.\n\n"
            . "## 4. Cookies und Tracking\nDiese Website setzt keine Cookies und verwendet keine Analyse- oder Tracking-Dienste. Deshalb gibt es auch keinen Cookie-Banner.\n\n"
            . "## 5. Schriftarten\nDiese Website nutzt die Systemschriften deines Geräts. Es wird keine Verbindung zu Servern von Google oder anderen Schriftanbietern aufgebaut.\n\n"
            . "## 6. Externe Links\nAuf dieser Website verlinke ich auf andere Websites, zum Beispiel auf Projekte. Erst wenn du einen solchen Link anklickst, werden Daten an den jeweiligen Anbieter übertragen. Für deren Datenverarbeitung ist der jeweilige Anbieter verantwortlich.\n\n"
            . "## 7. Deine Rechte\nDu hast das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18), Datenübertragbarkeit (Art. 20) und Widerspruch gegen Verarbeitungen auf Grundlage berechtigter Interessen (Art. 21 DSGVO). Schreib mir dafür einfach eine E-Mail.\n\nAußerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren. Für mich zuständig ist der Hessische Beauftragte für Datenschutz und Informationsfreiheit (HBDI) in Wiesbaden.";
    }
}
