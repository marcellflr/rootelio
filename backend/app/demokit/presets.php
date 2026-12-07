<?php
declare(strict_types=1);

/*
 * Vorlagen für den Demo-Generator. Platzhalter: {company}, {city}, {phone}, {trade}, {object}.
 * Fragen: type chips|num|area|text, req = Pflicht, suffix = Einheit hinter Zahlen in der Büro-Ansicht.
 */

$geb = ['k' => 'Gebäude', 'type' => 'chips', 'opts' => ['Einfamilienhaus', 'Mehrfamilienhaus', 'Gewerbe']];
$common = [
    'replies' => [
        'urgent' => "{anrede},\n\nwir haben Ihre Meldung erhalten ({detail}). Wir kommen {wann} vorbei, sichern den Schaden und besprechen alles Weitere vor Ort.",
        'besichtigung' => "{anrede},\n\nvielen Dank für Ihre Anfrage ({was}). Gerne schauen wir uns {object} vor Ort an. Passt Ihnen {tag} am {zeit}?",
        'rueckruf' => "{anrede},\n\nvielen Dank für Ihre Anfrage. Wir rufen Sie {rueckruf}kurz an, um ein paar Details zu klären.",
        'angebot' => "{anrede},\n\nvielen Dank für Ihre Anfrage{fotos}. Damit können wir gut arbeiten – Ihr Angebot schicken wir Ihnen in den nächsten Tagen.",
    ],
    'steps_after' => [
        ['Gespräch', 'Kostenlos und unverbindlich. Sie erzählen, wie es bei Ihnen läuft – ich höre zu und frage nach.'],
        ['Demo anpassen', 'An Ihre Leistungen, Fragen und Begriffe. Sie sehen vorher, wie es sich anfühlt.'],
        ['Festpreis-Angebot', 'Klarer Umfang, klarer Preis. Kein Abrechnen nach Stunden, keine Überraschungen.'],
        ['Umsetzung & Betreuung', 'Mit Zwischenständen. Nach dem Start kümmere ich mich auf Wunsch um Updates und Änderungen.'],
    ],
    'later' => ['Angebot als PDF direkt aus der Anfrage', 'Bewertungen auf der Website und im Google-Unternehmensprofil', 'Neue Referenzen selbst einstellen, in zwei Minuten', 'Stellenanzeigen, wenn Sie Verstärkung suchen'],
    'stays' => [
        ['Das Telefon', 'bleibt – die Nummer steht weiter ganz oben.'],
        ['Ihr Auftritt', 'bleibt erkennbar: Logo, Farben, Ihr Gesicht.'],
        ['Ihre Kunden', 'brauchen kein Konto und keine App.'],
    ],
    'notes_site' => [
        ['Anfrage statt Mail.', 'Kunden wählen ihr Anliegen und schicken Fotos mit. Sie müssen nicht nachfragen.'],
        ['Gefunden werden.', 'Seitentitel und Überschrift mit Leistung und Ort, dazu Ihr Einsatzgebiet und eigene Seiten je Leistung.'],
        ['Schnell und datenschutzfreundlich.', 'Bilder kleiner gerechnet, ohne Google-Dienste und Tracking – deshalb auch kein Cookie-Banner.'],
    ],
];

return [
    'dach' => $common + [
        'label' => 'Dachdecker (mit Notfall)',
        'trade' => 'Dachdeckermeisterbetrieb',
        'colors' => ['#1f2d3a', '#3d5a73', '#d08a3c'],
        'urgent' => 'notfall',
        'visit' => ['label' => 'Termin vor Ort', 'hint' => 'Wir schauen uns das Dach an und messen auf.', 'action' => 'Termin vorschlagen', 'state' => 'Termin geplant', 'kpi' => 'Termin offen', 'object' => 'das Dach'],
        'types' => [
            'notfall' => ['label' => 'Notfall', 'title' => 'Dachschaden melden', 'hint' => 'Sturm, undicht, Ziegel weg', 'icon' => 'alert', 'q' => [
                ['k' => 'Was ist passiert', 'type' => 'chips', 'opts' => ['Dach undicht – Wasser kommt rein', 'Ziegel / Schiefer abgedeckt', 'Dachrinne / Fallrohr', 'Sonstiger Sturmschaden'], 'req' => true],
                ['k' => 'Dringlichkeit', 'type' => 'chips', 'opts' => ['sofort', 'heute noch', 'in den nächsten Tagen'], 'req' => true],
                ['k' => 'Dachart', 'type' => 'chips', 'opts' => ['Schiefer', 'Ziegel / Pfannen', 'Flachdach', 'weiß nicht']],
                ['k' => 'Versicherung', 'type' => 'chips', 'opts' => ['schon gemeldet', 'noch nicht', 'weiß nicht']],
            ]],
            'dach' => ['label' => 'Dach & Dämmung', 'title' => 'Dach & Dämmung', 'hint' => 'Eindecken, Dachfenster, Dämmung, Gaube', 'icon' => 'roof', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Dach neu eindecken', 'Dachfenster', 'Dämmung', 'Gaube', 'Dachstuhl'], 'req' => true],
                ['k' => 'Dachart', 'type' => 'chips', 'opts' => ['Schiefer', 'Ziegel / Pfannen', 'Flachdach', 'weiß nicht']],
                ['k' => 'Fläche', 'type' => 'num', 'unit' => 'm² Dachfläche (ungefähr)', 'ph' => 'z. B. 120', 'suffix' => 'm²'],
                ['k' => 'Gebäude', 'type' => 'chips', 'opts' => ['Einfamilienhaus', 'Mehrfamilienhaus', 'Garage / Anbau', 'Gewerbe']],
            ]],
            'klempner' => ['label' => 'Rinne & Blech', 'title' => 'Dachrinne & Blech', 'hint' => 'Zink, Kupfer, Aluminium, Edelstahl', 'icon' => 'gutter', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Dachrinne', 'Fallrohr', 'Mauer- / Kaminabdeckung', 'Sonstiges'], 'req' => true],
                ['k' => 'Material', 'type' => 'chips', 'opts' => ['Zink', 'Kupfer', 'Aluminium', 'Edelstahl', 'egal / Beratung']],
                ['k' => 'Länge', 'type' => 'num', 'unit' => 'Meter (ungefähr)', 'ph' => 'z. B. 30', 'suffix' => 'm'],
            ]],
            'fassade' => ['label' => 'Fassade', 'title' => 'Fassade', 'hint' => 'Neu gestalten oder reparieren', 'icon' => 'facade', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Fassade neu verkleiden', 'Reparatur', 'Beratung'], 'req' => true],
                ['k' => 'Fläche', 'type' => 'num', 'unit' => 'm² (ungefähr)', 'ph' => 'z. B. 80', 'suffix' => 'm²'],
                $geb,
            ]],
            'sonstiges' => ['label' => 'Wartung & Sonstiges', 'title' => 'Wartung & Sonstiges', 'hint' => 'Inspektion, kleine Reparaturen …', 'icon' => 'tool', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Wartung / Inspektion', 'Kleine Reparatur', 'Sonstiges'], 'req' => true],
                ['k' => 'Beschreibung', 'type' => 'area', 'ph' => 'Worum geht es?', 'req' => true],
            ]],
        ],
        'hello' => ['Was ist los auf Ihrem Dach?', 'Melden Sie einen Schaden oder beschreiben Sie Ihr Vorhaben – in zwei Minuten, mit Fotos vom Handy. So können wir schneller helfen und kommen vorbereitet zu Ihnen.'],
        'info' => 'Wasser im Haus? Rufen Sie direkt an:',
        'photo_hint' => 'Am besten einmal das ganze Dach und einmal die Stelle aus der Nähe – aber bitte nur vom Boden oder Fenster aus, nicht aufs Dach steigen.',
        'note_ph' => 'z. B. Wasserfleck an der Decke im Schlafzimmer',
        'texts' => [
            'doneUrgent' => 'Ihre Schadensmeldung ist als Notfall markiert. Wir melden uns so schnell wie möglich.',
            'doneVisit' => 'Wir melden uns und machen einen Termin vor Ort aus.',
            'doneNoVisit' => 'Wir melden uns mit einer Einschätzung bei Ihnen.',
            'urgentTip' => 'Tipp für den Kunden: Schaden mit Fotos bei der Gebäudeversicherung melden.',
            'live' => 'Code mit dem Handy scannen, einen Schaden melden und ein Foto machen – die Anfrage erscheint hier nach wenigen Sekunden, mit Bild.',
        ],
        'side' => ['Statt „Schreiben Sie uns eine Mail“: Schadensmeldung und Anfrage mit Fotos.', [
            ['Notfall oder Projekt', 'Ein Sturmschaden landet als Notfall ganz oben. Für Dach, Rinne und Fassade fragt die Seite genau das, was Sie sonst am Telefon fragen.'],
            ['Fotos direkt vom Handy', 'Der Kunde fotografiert Dach und Schaden – Sie sehen sofort, ob es eilt und was Sie mitnehmen müssen.'],
            ['Landet sortiert bei Ihnen', 'Mit Dachart, Dringlichkeit, Ort und Rückrufzeit – auch unterwegs auf dem Handy.'],
        ]],
        'seeds' => [
            ['type' => 'notfall', 'ago' => 900, 'name' => 'Familie Roth', 'phone' => '0171 5550 144', 'wann' => '', 'details' => ['Was ist passiert' => 'Ziegel / Schiefer abgedeckt', 'Dringlichkeit' => 'heute noch', 'Dachart' => 'Schiefer', 'Versicherung' => 'noch nicht'], 'note' => 'Nach dem Sturm heute Nacht fehlen über dem Bad ein paar Platten.'],
            ['type' => 'dach', 'ago' => 5400, 'name' => 'Jana Weber', 'phone' => '0171 5550 231', 'wann' => 'in den nächsten Wochen', 'rueckruf' => 'nachmittags', 'details' => ['Was' => 'Dachfenster', 'Dachart' => 'Ziegel / Pfannen', 'Gebäude' => 'Einfamilienhaus'], 'note' => 'Zwei alte Dachfenster sollen getauscht werden.'],
            ['type' => 'klempner', 'ago' => 86400, 'name' => 'Thomas Klein', 'phone' => '0160 5550 870', 'wann' => 'flexibel', 'rueckruf' => 'vormittags', 'details' => ['Was' => 'Dachrinne', 'Material' => 'Zink', 'Länge' => '28 m']],
            ['type' => 'dach', 'ago' => 172800, 'status' => 'angebot', 'name' => 'Sabine Hof', 'phone' => '', 'email' => 'sabine.hof@example.com', 'wann' => 'in den nächsten Wochen', 'details' => ['Was' => 'Dämmung', 'Dachart' => 'Schiefer', 'Fläche' => '140 m²', 'Gebäude' => 'Einfamilienhaus'], 'note' => 'Termin vor Ort war am Montag, Angebot ist raus.'],
        ],
        'concept' => [
            'headline' => 'Aus Ihrer Visitenkarte wird ein Anfrage-Kanal.',
            'intro' => 'Ihre Website zeigt schon, wer Sie sind. Was fehlt, ist ein Weg, über den Kunden ihr Anliegen gleich richtig loswerden: Sturmschaden mit Fotos melden, Dachfenster oder Dachrinne anfragen – auch abends und am Wochenende.',
            'cards' => [
                ['Schaden melden statt Mail schreiben', 'Online sollte man einen Sturmschaden genauso schnell melden können wie am Telefon – mit Fotos und Dringlichkeit.'],
                ['Anfragen, mit denen Sie arbeiten können', 'Dachart, Fläche, Material, Fotos: Sie wissen vorher, was Sie erwartet, und fahren nicht umsonst raus.'],
                ['Bei Google gefunden werden', 'Mit Seitentitel, Überschrift, Ihren Orten und Referenzen – damit „Dachdecker {city}“ bei Ihnen landet.'],
            ],
            'block_b' => ['Schadensmeldung & Anfrage mit Fotos', 'Der eigentliche Zeitgewinn. Kunden wählen ihr Anliegen und beantworten genau die Fragen, die Sie sonst am Telefon stellen – inklusive Fotos vom Handy.', 'Im Büro: Notfälle stehen automatisch ganz oben'],
            'flow' => [
                ['Kunde meldet sich', 'Am Handy: Schaden oder Vorhaben wählen, ein paar Fragen, zwei Fotos – fertig. Auch nachts nach dem Sturm.'],
                ['Notfall ganz oben', 'In Ihrer Übersicht sehen Sie sofort, was eilt – mit Fotos, Ort und Rückrufzeit. Auch auf dem Handy.'],
                ['Ein Klick zur Antwort', 'Einsatz ankündigen, Termin vorschlagen oder „Angebot folgt“ – der Text ist fertig formuliert.'],
                ['Vorbereitet hinfahren', 'Sie wissen vorher, welches Material Sie mitnehmen müssen.'],
            ],
            'questions' => "Wie kommen Anfragen heute rein – Telefon, Mail, WhatsApp, Instagram?\nWie läuft der Notdienst – wer nimmt nachts und am Wochenende ab?\nWelche Leistungen möchten Sie ausbauen?\nWelche Orte gehören zu Ihrem Einsatzgebiet?\nWer betreut die jetzige Seite?",
        ],
        'website' => [
            'hero_title' => 'Ihr Dach in Meisterhand.',
            'hero_lead' => 'Dacheindeckung, Bauklempnerei, Fassaden und Wartung – für Ein- und Mehrfamilienhäuser in {city} und Umgebung.',
            'services' => "Dachdeckerei | Schiefer, Ziegel und Flachdach – Neueindeckung, Sanierung, Dachfenster und Dämmung.\nBauklempnerei | Dachrinnen, Fallrohre, Mauerabdeckungen und Verwahrungen aus Metall.\nFassade | Fassadenverkleidungen, die schützen und gut aussehen.\nWartung | Regelmäßiger Blick aufs Dach, damit aus kleinen Schäden keine großen werden.\nNotdienst | Bei Sturm- und Unwetterschäden schnell vor Ort.",
            'band' => ['Notdienst', 'Sturmschaden? Wasser im Haus?', 'Melden Sie den Schaden mit zwei Fotos – oder rufen Sie direkt an. Wir sichern Ihr Dach so schnell wie möglich.', 'Schaden melden'],
            'faq' => [
                ['Mein Dach ist undicht. Was soll ich tun?', 'Räumen Sie Wertsachen aus dem Bereich, stellen Sie einen Eimer unter und rufen Sie uns an oder melden Sie den Schaden online. Bitte steigen Sie nicht selbst aufs Dach.'],
                ['Zahlt die Versicherung den Sturmschaden?', 'Oft ja. Melden Sie den Schaden zeitnah bei Ihrer Versicherung und machen Sie Fotos. Wir dokumentieren den Schaden vor Ort für Sie.'],
                ['Was brauchen Sie für ein Angebot?', 'Was gemacht werden soll, die ungefähre Dachfläche und ein paar Fotos. Den Rest klären wir bei einem Termin vor Ort.'],
            ],
            'note_urgent' => ['Notdienst sichtbar.', 'Ihr Notdienst ist ein echtes Argument. Er bekommt einen eigenen roten Bereich – mit Telefon und Schadensmeldung.'],
        ],
    ],

    'geruest' => $common + [
        'label' => 'Gerüstbau',
        'trade' => 'Gerüstbau',
        'colors' => ['#22303c', '#2f6f8f', '#e0a526'],
        'urgent' => null,
        'visit' => ['label' => 'Aufmaß vor Ort', 'hint' => 'Wir schauen uns das Gebäude an und messen auf.', 'action' => 'Aufmaß vorschlagen', 'state' => 'Aufmaß geplant', 'kpi' => 'Aufmaß offen', 'object' => 'das Gebäude'],
        'types' => [
            'fassade' => ['label' => 'Fassadengerüst', 'title' => 'Fassadengerüst', 'hint' => 'Anstrich, Dämmung, Fenster', 'icon' => 'scaffold', 'q' => [
                ['k' => 'Wofür', 'type' => 'chips', 'opts' => ['Anstrich / Putz', 'Dämmung', 'Fenster / Rollläden', 'Sonstiges'], 'req' => true],
                ['k' => 'Gebäude', 'type' => 'chips', 'opts' => ['Einfamilienhaus', 'Mehrfamilienhaus', 'Gewerbe / Halle']],
                ['k' => 'Seiten', 'type' => 'chips', 'opts' => ['1 Seite', '2 Seiten', '3 Seiten', 'rundum']],
                ['k' => 'Länge', 'type' => 'num', 'unit' => 'Meter Fassade (gesamt)', 'ph' => 'z. B. 24', 'suffix' => 'm', 'req' => true],
                ['k' => 'Höhe', 'type' => 'chips', 'opts' => ['bis 6 m', '6–9 m', '9–12 m', 'über 12 m'], 'req' => true],
                ['k' => 'Standzeit', 'type' => 'chips', 'opts' => ['bis 2 Wochen', '2–4 Wochen', '1–2 Monate', 'länger']],
            ]],
            'dach' => ['label' => 'Dachgerüst', 'title' => 'Dachgerüst & Dachfang', 'hint' => 'Eindecken, Rinne, PV-Anlage', 'icon' => 'roof', 'q' => [
                ['k' => 'Wofür', 'type' => 'chips', 'opts' => ['Dach neu eindecken', 'Dachrinne / Reparatur', 'PV-Anlage', 'Schornstein'], 'req' => true],
                ['k' => 'Länge', 'type' => 'num', 'unit' => 'Meter Traufe', 'ph' => 'z. B. 12', 'suffix' => 'm', 'req' => true],
                ['k' => 'Höhe', 'type' => 'chips', 'opts' => ['bis 6 m', '6–9 m', '9–12 m', 'über 12 m'], 'req' => true],
                ['k' => 'Standzeit', 'type' => 'chips', 'opts' => ['bis 2 Wochen', '2–4 Wochen', '1–2 Monate', 'länger']],
            ]],
            'verleih' => ['label' => 'Gerüst mieten', 'title' => 'Gerüst mieten', 'hint' => 'Rollgerüst und Material für Selbermacher', 'icon' => 'truck', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Rollgerüst', 'Gerüstmaterial', 'Bitte beraten Sie mich'], 'req' => true],
                ['k' => 'Arbeitshöhe', 'type' => 'chips', 'opts' => ['bis 4 m', '4–6 m', '6–8 m', 'höher']],
                ['k' => 'Mietdauer', 'type' => 'chips', 'opts' => ['Wochenende', '1 Woche', '2 Wochen', 'länger']],
                ['k' => 'Übergabe', 'type' => 'chips', 'opts' => ['Abholung', 'Lieferung']],
            ]],
            'sonstiges' => ['label' => 'Sonstiges', 'title' => 'Was liegt an?', 'hint' => 'Treppenturm, Wetterschutz, Innengerüst', 'icon' => 'tool', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Treppenturm', 'Notdach / Wetterschutz', 'Innengerüst', 'Großprojekt / Gewerbe', 'Sonstiges'], 'req' => true],
                ['k' => 'Beschreibung', 'type' => 'area', 'ph' => 'Was soll eingerüstet werden?', 'req' => true],
            ]],
        ],
        'hello' => ['Welches Gerüst brauchen Sie?', 'Beschreiben Sie Ihr Vorhaben in zwei Minuten – mit Maßen und Fotos vom Handy. So bekommen Sie schneller ein Angebot.'],
        'info' => 'Lieber direkt sprechen?',
        'photo_hint' => 'Am besten jede Seite, die eingerüstet werden soll, einmal ganz – und die Fläche, auf der das Gerüst stehen würde.',
        'note_ph' => 'z. B. Der Maler fängt Mitte des Monats an.',
        'texts' => [
            'doneUrgent' => '', 'doneVisit' => 'Wir melden uns und machen einen Termin zum Aufmaß aus.', 'doneNoVisit' => 'Wir melden uns mit einem Angebot bei Ihnen.',
            'urgentTip' => '', 'live' => 'Code mit dem Handy scannen, Gerüstart wählen und ein Foto machen – die Anfrage erscheint hier nach wenigen Sekunden, mit Bild.',
        ],
        'side' => ['Statt „Schreiben Sie uns eine Mail“: Gerüstanfrage mit Maßen und Fotos.', [
            ['Die richtigen Fragen', 'Länge, Höhe, Seiten, Standzeit – genau das, was Sie für ein Angebot wissen müssen.'],
            ['Fotos direkt vom Handy', 'Sie sehen vorher die Aufstellfläche und die Fassade.'],
            ['Landet sortiert bei Ihnen', 'Mit allen Maßen, Ort und Rückrufzeit – auch unterwegs auf dem Handy.'],
        ]],
        'seeds' => [
            ['type' => 'fassade', 'ago' => 1800, 'name' => 'Jana Weber', 'phone' => '0171 5550 231', 'wann' => 'in den nächsten Wochen', 'rueckruf' => 'nachmittags', 'details' => ['Wofür' => 'Anstrich / Putz', 'Gebäude' => 'Einfamilienhaus', 'Seiten' => 'rundum', 'Länge' => '38 m', 'Höhe' => '6–9 m', 'Standzeit' => '2–4 Wochen'], 'note' => 'Der Maler fängt Mitte des Monats an.'],
            ['type' => 'dach', 'ago' => 7200, 'name' => 'Familie Roth', 'phone' => '0171 5550 144', 'email' => 'roth@example.com', 'wann' => 'so schnell wie möglich', 'details' => ['Wofür' => 'Dach neu eindecken', 'Länge' => '12 m', 'Höhe' => '6–9 m', 'Standzeit' => '1–2 Monate'], 'note' => 'Dachdecker ist beauftragt, Start nach Absprache.'],
            ['type' => 'verleih', 'ago' => 86400, 'name' => 'Thomas Klein', 'phone' => '0160 5550 870', 'wann' => 'flexibel', 'besichtigung' => false, 'rueckruf' => 'vormittags', 'details' => ['Was' => 'Rollgerüst', 'Arbeitshöhe' => '4–6 m', 'Mietdauer' => '1 Woche', 'Übergabe' => 'Abholung']],
            ['type' => 'fassade', 'ago' => 172800, 'status' => 'angebot', 'name' => 'Sabine Hof (Hausverwaltung)', 'email' => 'sabine.hof@example.com', 'phone' => '0160 5550 12', 'wann' => 'in den nächsten Wochen', 'details' => ['Wofür' => 'Dämmung', 'Gebäude' => 'Mehrfamilienhaus', 'Seiten' => '3 Seiten', 'Länge' => '54 m', 'Höhe' => '9–12 m'], 'note' => 'Aufmaß war am Dienstag, Angebot ist raus.'],
        ],
        'concept' => [
            'headline' => 'Gerüstanfragen mit allen Maßen – statt drei Rückfragen.',
            'intro' => 'Für ein Gerüstangebot brauchen Sie immer dieselben Angaben: Länge, Höhe, Seiten, Standzeit, Aufstellfläche. Mein Vorschlag: Ihre Kunden geben genau das online an – mit Fotos vom Handy.',
            'cards' => [
                ['Maße statt Rückfragen', 'Die Anfrage fragt Länge, Höhe und Seiten ab. Sie können sofort grob kalkulieren.'],
                ['Fotos von der Baustelle', 'Aufstellfläche und Fassade sehen Sie vorher – Sie fahren nicht umsonst zum Aufmaß.'],
                ['Bei Google gefunden werden', 'Mit Seitentitel, Überschrift und Ihren Orten – damit „Gerüstbau {city}“ bei Ihnen landet.'],
            ],
            'block_b' => ['Gerüstanfrage mit Maßen & Fotos', 'Der eigentliche Zeitgewinn. Kunden wählen Fassade, Dach oder Mietgerüst und beantworten genau die Fragen, die Sie für ein Angebot brauchen.', 'Im Büro: alle Maße auf einen Blick'],
            'flow' => [
                ['Kunde fragt an', 'Am Handy: Gerüstart wählen, Maße schätzen, zwei Fotos – fertig.'],
                ['Alles auf einen Blick', 'In Ihrer Übersicht stehen Maße, Ort, Standzeit und Fotos.'],
                ['Ein Klick zur Antwort', 'Aufmaß vorschlagen, Rückruf ankündigen oder „Angebot folgt“ – der Text ist fertig formuliert.'],
                ['Schneller zum Angebot', 'Oft reicht die Anfrage schon für ein erstes Angebot.'],
            ],
            'questions' => "Wie kommen Anfragen heute rein – Telefon, Mail, WhatsApp?\nWelche Angaben fehlen Ihnen am häufigsten?\nVermieten Sie auch Rollgerüste an Privatleute?\nWelche Orte gehören zu Ihrem Einsatzgebiet?\nWer betreut die jetzige Seite?",
        ],
        'website' => [
            'hero_title' => 'Sicher eingerüstet. Pünktlich aufgebaut.',
            'hero_lead' => 'Fassaden- und Dachgerüste für Privat, Handwerk und Gewerbe in {city} und Umgebung – plus Rollgerüste zum Mieten.',
            'services' => "Fassadengerüste | Für Anstrich, Dämmung, Fenster und Sanierung – passend zu Ihrem Gebäude.\nDachgerüste & Dachfang | Sicheres Arbeiten am Dach, auch für PV-Anlagen.\nGerüst mieten | Rollgerüste und Material für Selbermacher, zum Abholen oder geliefert.\nSonderlösungen | Treppentürme, Wetterschutz und Innengerüste.",
            'band' => null,
            'faq' => [
                ['Was brauchen Sie für ein Angebot?', 'Länge der Fassade, ungefähre Höhe, wie viele Seiten und wie lange das Gerüst stehen soll. Ein paar Fotos helfen sehr.'],
                ['Brauche ich eine Genehmigung?', 'Steht das Gerüst auf öffentlichem Grund, z. B. auf dem Gehweg, muss eine Sondernutzung beantragt werden. Wir sagen Ihnen, was zu tun ist.'],
                ['Wie schnell können Sie aufbauen?', 'Das hängt von der Saison ab. Mit Ihrer Anfrage sagen wir Ihnen einen konkreten Termin.'],
            ],
            'note_urgent' => null,
        ],
    ],

    'schornstein' => $common + [
        'label' => 'Schornsteinfeger / Energieberatung',
        'trade' => 'Schornsteinfegermeister & Energieberater',
        'colors' => ['#2a2523', '#8a4b2a', '#d9a441'],
        'urgent' => null,
        'visit' => ['label' => 'Termin vor Ort', 'hint' => 'Wir kommen vorbei und sehen uns die Anlage an.', 'action' => 'Termin vorschlagen', 'state' => 'Termin geplant', 'kpi' => 'Termin offen', 'object' => 'Ihre Anlage'],
        'types' => [
            'termin' => ['label' => 'Termin', 'title' => 'Termin verschieben', 'hint' => 'Kehr- oder Messtermin passt nicht?', 'icon' => 'calendar', 'q' => [
                ['k' => 'Was steht an', 'type' => 'chips', 'opts' => ['Feuerstättenschau', 'Kehren und Messen', 'Abgasmessung', 'weiß nicht'], 'req' => true],
                ['k' => 'Neuer Zeitraum', 'type' => 'chips', 'opts' => ['nächste Woche', 'in 2–3 Wochen', 'flexibel'], 'req' => true],
                ['k' => 'Nummer auf dem Zettel', 'type' => 'text', 'ph' => 'z. B. 2-0418'],
            ]],
            'anlage' => ['label' => 'Neue Anlage', 'title' => 'Neue Heizung oder Ofen', 'hint' => 'Abnahme, Anschluss, Bescheinigung', 'icon' => 'flame', 'q' => [
                ['k' => 'Was', 'type' => 'chips', 'opts' => ['Neue Heizung', 'Kaminofen anschließen', 'Abnahme / Bescheinigung', 'Schornstein prüfen'], 'req' => true],
                ['k' => 'Brennstoff', 'type' => 'chips', 'opts' => ['Gas', 'Öl', 'Holz / Pellets', 'weiß nicht']],
                $geb,
            ]],
            'energie' => ['label' => 'Energieberatung', 'title' => 'Energieberatung', 'hint' => 'Energieausweis, Förderung, Heizungstausch', 'icon' => 'energy', 'q' => [
                ['k' => 'Thema', 'type' => 'chips', 'opts' => ['Energieausweis', 'Förderung / Sanierungsfahrplan', 'Heizungstausch', 'Dämmung'], 'req' => true],
                $geb,
                ['k' => 'Baujahr', 'type' => 'num', 'unit' => '(ungefähr)', 'ph' => 'z. B. 1975'],
            ]],
            'sonstiges' => ['label' => 'Sonstiges', 'title' => 'Sonstiges', 'hint' => 'Frage, Rechnung, Bescheid …', 'icon' => 'chat', 'q' => [
                ['k' => 'Beschreibung', 'type' => 'area', 'ph' => 'Worum geht es?', 'req' => true],
            ]],
        ],
        'hello' => ['Wie können wir helfen?', 'Termin verschieben, neue Heizung anmelden oder Energieberatung anfragen – in zwei Minuten, ohne Warteschleife.'],
        'info' => 'Lieber direkt sprechen?',
        'photo_hint' => 'Zum Beispiel vom Typenschild der Heizung oder vom Ofen – das spart Rückfragen.',
        'note_ph' => 'z. B. Wir sind vormittags nur dienstags zu Hause.',
        'texts' => [
            'doneUrgent' => '', 'doneVisit' => 'Wir melden uns und schlagen einen Termin vor.', 'doneNoVisit' => 'Wir melden uns bei Ihnen.',
            'urgentTip' => '', 'live' => 'Code mit dem Handy scannen, ein Anliegen wählen und abschicken – die Anfrage erscheint hier nach wenigen Sekunden.',
        ],
        'side' => ['Statt Telefon-Pingpong: Anliegen direkt online.', [
            ['Termin verschieben', 'Ohne Anruf – der Kunde wählt einen neuen Zeitraum, Sie planen in Ruhe.'],
            ['Neue Anlagen sauber erfasst', 'Brennstoff, Gebäude, Fotos vom Typenschild – bevor Sie hinfahren.'],
            ['Landet sortiert bei Ihnen', 'Mit Ort und Rückrufzeit – auch unterwegs auf dem Handy.'],
        ]],
        'seeds' => [
            ['type' => 'termin', 'ago' => 1200, 'name' => 'Jana Weber', 'phone' => '0171 5550 231', 'wann' => 'flexibel', 'besichtigung' => false, 'rueckruf' => 'nachmittags', 'details' => ['Was steht an' => 'Kehren und Messen', 'Neuer Zeitraum' => 'in 2–3 Wochen'], 'note' => 'Wir sind in der Woche im Urlaub.'],
            ['type' => 'anlage', 'ago' => 6000, 'name' => 'Familie Roth', 'phone' => '0171 5550 144', 'wann' => 'in den nächsten Wochen', 'details' => ['Was' => 'Kaminofen anschließen', 'Brennstoff' => 'Holz / Pellets', 'Gebäude' => 'Einfamilienhaus'], 'note' => 'Der Ofen ist schon gekauft.'],
            ['type' => 'energie', 'ago' => 90000, 'name' => 'Thomas Klein', 'phone' => '0160 5550 870', 'wann' => 'flexibel', 'rueckruf' => 'vormittags', 'details' => ['Thema' => 'Heizungstausch', 'Gebäude' => 'Einfamilienhaus', 'Baujahr' => '1978']],
            ['type' => 'anlage', 'ago' => 180000, 'status' => 'angebot', 'name' => 'Sabine Hof', 'email' => 'sabine.hof@example.com', 'phone' => '', 'details' => ['Was' => 'Abnahme / Bescheinigung', 'Brennstoff' => 'Gas', 'Gebäude' => 'Mehrfamilienhaus']],
        ],
        'concept' => [
            'headline' => 'Weniger Telefon, mehr Zeit für die Arbeit vor Ort.',
            'intro' => 'Viele Anrufe drehen sich um dieselben Dinge: Termin passt nicht, neue Heizung, Frage zur Förderung. Mein Vorschlag: Ihre Kunden erledigen das online – sortiert und mit allen Angaben.',
            'cards' => [
                ['Termine ohne Telefon-Pingpong', 'Kunden verschieben ihren Termin selbst und nennen einen neuen Zeitraum.'],
                ['Neue Anlagen sauber erfasst', 'Brennstoff, Gebäude und Fotos vom Typenschild kommen gleich mit.'],
                ['Bei Google gefunden werden', 'Mit Seitentitel, Überschrift und Ihrem Kehrbezirk – damit „Schornsteinfeger {city}“ bei Ihnen landet.'],
            ],
            'block_b' => ['Anliegen online statt am Telefon', 'Der eigentliche Zeitgewinn. Kunden wählen ihr Anliegen und beantworten genau die Fragen, die Sie sonst am Telefon stellen.', 'Im Büro: alles sortiert nach Anliegen'],
            'flow' => [
                ['Kunde meldet sich', 'Am Handy: Anliegen wählen, ein paar Fragen, fertig – auch abends.'],
                ['Sortiert im Büro', 'Termine, neue Anlagen und Beratung getrennt, mit allen Angaben.'],
                ['Ein Klick zur Antwort', 'Termin vorschlagen, Rückruf ankündigen oder „Angebot folgt“ – der Text ist fertig formuliert.'],
                ['Vorbereitet hinfahren', 'Sie wissen vorher, was Sie vor Ort erwartet.'],
            ],
            'questions' => "Welche Anrufe kosten Sie heute die meiste Zeit?\nWie werden Kehrtermine heute angekündigt?\nWie wichtig ist die Energieberatung für Sie?\nWer betreut die jetzige Seite?",
        ],
        'website' => [
            'hero_title' => 'Sicher heizen. Energie sparen.',
            'hero_lead' => 'Ihr Schornsteinfeger und Energieberater in {city} – für Kehren und Messen, neue Anlagen und Förderberatung.',
            'services' => "Kehren & Messen | Feuerstättenschau, Abgasmessung und Kehrarbeiten – pünktlich und sauber.\nNeue Anlagen | Abnahme von Heizungen und Kaminöfen, Beratung vor dem Kauf.\nEnergieberatung | Energieausweis, Sanierungsfahrplan und Fördermittel.\nBrandschutz | Prüfung von Schornsteinen und Abgasanlagen.",
            'band' => null,
            'faq' => [
                ['Mein Termin passt nicht. Was tun?', 'Verschieben Sie ihn einfach online oder rufen Sie uns an. Wir finden einen neuen Termin.'],
                ['Ich habe einen neuen Kaminofen gekauft.', 'Melden Sie ihn vor der ersten Nutzung bei uns an – wir prüfen den Anschluss und stellen die Bescheinigung aus.'],
                ['Gibt es Förderung für eine neue Heizung?', 'Oft ja. In der Energieberatung schauen wir, welche Programme für Sie passen.'],
            ],
            'note_urgent' => null,
        ],
    ],

    'handwerk' => $common + [
        'label' => 'Allgemeines Handwerk',
        'trade' => 'Meisterbetrieb',
        'colors' => ['#1f2a33', '#2f6b5a', '#e07a3c'],
        'urgent' => null,
        'visit' => ['label' => 'Termin vor Ort', 'hint' => 'Wir schauen uns das vor Ort an.', 'action' => 'Termin vorschlagen', 'state' => 'Termin geplant', 'kpi' => 'Termin offen', 'object' => 'das'],
        'types' => [],
        'type_lines' => "Reparatur | Etwas ist kaputt oder funktioniert nicht\nNeues Projekt | Umbau, Neubau, Modernisierung\nWartung | Regelmäßige Prüfung und Pflege\nBeratung | Sie wissen noch nicht genau, was Sie brauchen",
        'urgent_type' => ['label' => 'Notfall', 'title' => 'Notfall melden', 'hint' => 'Es eilt – schnelle Hilfe', 'icon' => 'alert', 'q' => [
            ['k' => 'Was ist passiert', 'type' => 'area', 'ph' => 'Kurz beschreiben', 'req' => true],
            ['k' => 'Dringlichkeit', 'type' => 'chips', 'opts' => ['sofort', 'heute noch', 'in den nächsten Tagen'], 'req' => true],
        ]],
        'generic_q' => [
            ['k' => 'Worum geht es', 'type' => 'area', 'ph' => 'Beschreiben Sie kurz Ihr Anliegen', 'req' => true],
            ['k' => 'Objekt', 'type' => 'chips', 'opts' => ['Wohnung', 'Einfamilienhaus', 'Mehrfamilienhaus', 'Gewerbe']],
            ['k' => 'Umfang', 'type' => 'chips', 'opts' => ['klein (Reparatur)', 'mittel', 'groß (Projekt)', 'weiß nicht']],
        ],
        'hello' => ['Wie können wir helfen?', 'Beschreiben Sie Ihr Anliegen in zwei Minuten – mit Fotos vom Handy. So können wir schneller helfen und kommen vorbereitet zu Ihnen.'],
        'info' => 'Lieber direkt sprechen?',
        'photo_hint' => 'Am besten einmal den ganzen Bereich und einmal die Stelle aus der Nähe.',
        'note_ph' => 'z. B. Wann sind Sie gut erreichbar?',
        'texts' => [
            'doneUrgent' => 'Ihre Meldung ist als Notfall markiert. Wir melden uns so schnell wie möglich.',
            'doneVisit' => 'Wir melden uns und machen einen Termin vor Ort aus.', 'doneNoVisit' => 'Wir melden uns mit einer Einschätzung bei Ihnen.',
            'urgentTip' => '', 'live' => 'Code mit dem Handy scannen, ein Anliegen wählen und ein Foto machen – die Anfrage erscheint hier nach wenigen Sekunden, mit Bild.',
        ],
        'side' => ['Statt „Schreiben Sie uns eine Mail“: Anfrage mit Fotos.', [
            ['Das passende Anliegen', 'Kunden wählen, worum es geht – die Seite fragt genau das, was Sie sonst am Telefon fragen.'],
            ['Fotos direkt vom Handy', 'Sie sehen sofort, was Sie erwartet und was Sie mitnehmen müssen.'],
            ['Landet sortiert bei Ihnen', 'Mit Ort und Rückrufzeit – auch unterwegs auf dem Handy.'],
        ]],
        'seeds' => [],
        'concept' => [
            'headline' => 'Aus Ihrer Visitenkarte wird ein Anfrage-Kanal.',
            'intro' => 'Ihre Website zeigt schon, wer Sie sind. Was fehlt, ist ein Weg, über den Kunden ihr Anliegen gleich richtig loswerden – mit Fotos und allen Angaben, auch abends und am Wochenende.',
            'cards' => [
                ['Anfrage statt Mail', 'Kunden wählen ihr Anliegen und beantworten ein paar kurze Fragen – statt selbst zu überlegen, was sie schreiben.'],
                ['Fotos vom Handy', 'Sie sehen vorher, was Sie erwartet, und fahren nicht umsonst raus.'],
                ['Bei Google gefunden werden', 'Mit Seitentitel, Überschrift und Ihren Orten – damit Kunden in {city} bei Ihnen landen.'],
            ],
            'block_b' => ['Anfrage mit Fotos', 'Der eigentliche Zeitgewinn. Kunden wählen ihr Anliegen und beantworten genau die Fragen, die Sie sonst am Telefon stellen – inklusive Fotos vom Handy.', 'Im Büro: alles sortiert, mit Fotos und Rückrufzeit'],
            'flow' => [
                ['Kunde meldet sich', 'Am Handy: Anliegen wählen, ein paar Fragen, zwei Fotos – fertig.'],
                ['Sortiert im Büro', 'In Ihrer Übersicht sehen Sie sofort, was ansteht – mit Fotos, Ort und Rückrufzeit.'],
                ['Ein Klick zur Antwort', 'Termin vorschlagen, Rückruf ankündigen oder „Angebot folgt“ – der Text ist fertig formuliert.'],
                ['Vorbereitet hinfahren', 'Sie wissen vorher, was Sie vor Ort erwartet.'],
            ],
            'questions' => "Wie kommen Anfragen heute rein – Telefon, Mail, WhatsApp?\nWelche Rückfragen stellen Sie fast immer?\nWelche Leistungen möchten Sie ausbauen?\nWelche Orte gehören zu Ihrem Einsatzgebiet?\nWer betreut die jetzige Seite?",
        ],
        'website' => [
            'hero_title' => 'Gute Arbeit aus {city}.',
            'hero_lead' => 'Ihr Meisterbetrieb für {city} und Umgebung – zuverlässig, sauber und mit festen Ansprechpartnern.',
            'services' => '',
            'band' => ['Notdienst', 'Es eilt?', 'Melden Sie den Notfall mit zwei Fotos – oder rufen Sie direkt an.', 'Notfall melden'],
            'faq' => [
                ['Was brauchen Sie für ein Angebot?', 'Eine kurze Beschreibung und ein paar Fotos. Den Rest klären wir am Telefon oder vor Ort.'],
                ['Wie schnell können Sie kommen?', 'Das hängt von der Auftragslage ab. Mit Ihrer Anfrage nennen wir Ihnen einen konkreten Termin.'],
                ['In welchen Orten sind Sie unterwegs?', 'In {city} und Umgebung. Fragen Sie gern nach, wenn Sie etwas weiter weg wohnen.'],
            ],
            'note_urgent' => ['Notdienst sichtbar.', 'Wenn es eilt, finden Kunden sofort den Weg zu Ihnen – mit Telefon und Notfall-Meldung.'],
        ],
    ],
];
