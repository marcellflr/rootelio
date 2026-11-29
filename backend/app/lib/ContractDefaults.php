<?php
declare(strict_types=1);

/**
 * Startbausteine für Verträge (Webprojekte zwischen Unternehmern, deutsches Recht).
 * WICHTIG: Vorlagen, keine Rechtsberatung – vor dem ersten Einsatz anwaltlich prüfen lassen.
 *
 * Platzhalter: {auftraggeber} {auftragnehmer} {projekt} {leistungen} {verguetung} {zahlungsplan} {zahlungsziel}
 * {startdatum} {zieldatum} {feedbackfrist} {freigaberunden} {abnahmefrist} {nutzungsrecht} {quellcode}
 * {gewaehrleistung} {stundensatz} {hosting} {betreuung} {monatspreis} {stunden_inklusive} {reaktionszeit}
 * {mindestlaufzeit} {kuendigungsfrist} {gerichtsstand} {umsatzsteuer}
 * Absätze durch Leerzeile, „(1)“ usw. für nummerierte Absätze, „- “ für Aufzählungen.
 */
final class ContractDefaults
{
    public const TYPES = [
        'project' => ['label' => 'Projektvertrag', 'title' => 'Vertrag über die Erstellung einer digitalen Lösung', 'hint' => 'Website oder Webanwendung zum Festpreis oder nach Aufwand (Werkvertrag).'],
        'care'    => ['label' => 'Betreuungsvertrag', 'title' => 'Vertrag über Betreuung und Wartung', 'hint' => 'Laufende Wartung, Updates und Support gegen monatliche Pauschale (Dienstvertrag).'],
        'combo'   => ['label' => 'Projekt + Betreuung', 'title' => 'Vertrag über die Erstellung und Betreuung einer digitalen Lösung', 'hint' => 'Beides in einem Vertrag: Erstellung, danach laufende Betreuung.'],
    ];

    /** @return list<array{key:string,title:string,types:string,default_on:int,body:string}> */
    public static function clauses(): array
    {
        return [
            ['key' => 'gegenstand', 'title' => 'Vertragsgegenstand', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer erbringt für den Auftraggeber Leistungen im Rahmen des Projekts „{projekt}“. Art und Umfang der Leistungen ergeben sich aus diesem Vertrag und der Leistungsbeschreibung in § 2.\n\n"
                . "(2) Für die Erstellung der Lösung gelten die Vorschriften über den Werkvertrag (§§ 631 ff. BGB). Für laufende Betreuungsleistungen gelten die Vorschriften über den Dienstvertrag (§§ 611 ff. BGB), soweit dieser Vertrag nichts anderes regelt.\n\n"
                . "(3) Allgemeine Geschäftsbedingungen des Auftraggebers gelten nur, wenn der Auftragnehmer ihnen ausdrücklich in Textform zustimmt."],
            ['key' => 'leistungen', 'title' => 'Leistungsumfang', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer erbringt folgende Leistungen:\n\n{leistungen}\n\n"
                . "(2) Leistungen, die hier nicht aufgeführt sind, gehören nicht zum Vertragsumfang. Sie können gesondert beauftragt werden ({§aenderungen}).\n\n"
                . "(3) Der Auftragnehmer entscheidet über die technische Umsetzung nach eigenem fachlichen Ermessen, soweit diese den vereinbarten Zweck erfüllt."],
            ['key' => 'mitwirkung', 'title' => 'Mitwirkung des Auftraggebers', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftraggeber stellt alle für die Umsetzung nötigen Inhalte (insbesondere Texte, Bilder, Logos), Informationen und Zugänge rechtzeitig und in geeigneter digitaler Form bereit.\n\n"
                . "(2) Der Auftraggeber benennt eine Ansprechperson, die verbindliche Entscheidungen treffen kann, und gibt Rückmeldungen zu Entwürfen und Zwischenständen innerhalb von {feedbackfrist} Werktagen.\n\n"
                . "(3) Kommt der Auftraggeber seinen Mitwirkungspflichten nicht oder nicht rechtzeitig nach, verschieben sich vereinbarte Termine entsprechend. Dadurch entstehender Mehraufwand kann nach Aufwand berechnet werden."],
            ['key' => 'termine', 'title' => 'Termine', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Der Projektstart ist für den {startdatum} vorgesehen. Die Fertigstellung zur Abnahme ist für den {zieldatum} geplant.\n\n"
                . "(2) Termine sind nur verbindlich, wenn sie ausdrücklich als verbindlich vereinbart werden. Sie setzen die rechtzeitige Mitwirkung des Auftraggebers voraus."],
            ['key' => 'verguetung', 'title' => 'Vergütung', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) {verguetung}\n\n"
                . "(2) Leistungen über den vereinbarten Umfang hinaus werden nach Aufwand mit {stundensatz} je Stunde berechnet, sofern nichts anderes vereinbart ist.\n\n"
                . "(3) {umsatzsteuer}\n\n"
                . "(4) Kosten für Leistungen Dritter (z. B. Domains, Hosting, kostenpflichtige Lizenzen, Bilddatenbanken) sind nicht enthalten, soweit sie nicht ausdrücklich aufgeführt sind."],
            ['key' => 'zahlung', 'title' => 'Zahlungsbedingungen', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Die Vergütung wird wie folgt fällig:\n\n{zahlungsplan}\n\n"
                . "(2) Rechnungen sind innerhalb von {zahlungsziel} Tagen nach Zugang ohne Abzug zu zahlen.\n\n"
                . "(3) Gerät der Auftraggeber in Zahlungsverzug, kann der Auftragnehmer weitere Arbeiten bis zum Ausgleich der offenen Beträge zurückstellen."],
            ['key' => 'aenderungen', 'title' => 'Änderungswünsche und Korrekturschleifen', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Im vereinbarten Preis sind {freigaberunden} Korrekturschleifen je Entwurfsphase enthalten.\n\n"
                . "(2) Wünscht der Auftraggeber Änderungen am vereinbarten Leistungsumfang, teilt er dies in Textform mit. Der Auftragnehmer prüft die Auswirkungen auf Aufwand, Vergütung und Termine und unterbreitet ein Angebot. Die Änderung wird erst nach Zustimmung des Auftraggebers in Textform umgesetzt."],
            ['key' => 'abnahme', 'title' => 'Abnahme', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer zeigt dem Auftraggeber die Fertigstellung an und stellt die Leistung zur Abnahme bereit. Der Auftraggeber prüft die Leistung innerhalb von {abnahmefrist} Werktagen und erklärt die Abnahme oder teilt festgestellte Mängel in Textform mit.\n\n"
                . "(2) Unwesentliche Mängel berechtigen nicht zur Verweigerung der Abnahme; sie werden im Rahmen der Gewährleistung beseitigt.\n\n"
                . "(3) Die Leistung gilt als abgenommen, wenn der Auftraggeber sie nach Ablauf der Frist nach Absatz 1 nicht unter Angabe mindestens eines Mangels abgelehnt hat (§ 640 Abs. 2 BGB). Sie gilt außerdem als abgenommen, sobald der Auftraggeber sie produktiv nutzt, insbesondere die Website veröffentlicht, ohne wesentliche Mängel gerügt zu haben.\n\n"
                . "(4) In sich abgeschlossene Teilleistungen können gesondert abgenommen werden."],
            ['key' => 'nutzungsrechte', 'title' => 'Nutzungsrechte', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Mit vollständiger Zahlung der Vergütung räumt der Auftragnehmer dem Auftraggeber an den für ihn erstellten Arbeitsergebnissen ein {nutzungsrecht}, zeitlich und räumlich unbeschränktes Nutzungsrecht für den vertraglich vorgesehenen Zweck ein. Bis zur vollständigen Zahlung ist die Nutzung nur widerruflich gestattet.\n\n"
                . "(2) {quellcode}\n\n"
                . "(3) Der Auftragnehmer bleibt berechtigt, allgemeines Know-how sowie wiederverwendbare, nicht kundenspezifische Komponenten, Werkzeuge und Programmteile auch für andere Projekte zu nutzen.\n\n"
                . "(4) Für eingesetzte Komponenten Dritter, insbesondere Open-Source-Software, gelten deren Lizenzbedingungen. Der Auftragnehmer weist auf wesentliche Lizenzpflichten hin."],
            ['key' => 'inhalte', 'title' => 'Inhalte und Rechte Dritter', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftraggeber ist für die von ihm bereitgestellten Inhalte verantwortlich und versichert, dass er über die erforderlichen Rechte daran verfügt und die Inhalte nicht gegen geltendes Recht verstoßen.\n\n"
                . "(2) Der Auftraggeber stellt den Auftragnehmer von Ansprüchen Dritter frei, die aus einer Verletzung dieser Pflichten entstehen, einschließlich angemessener Kosten der Rechtsverteidigung.\n\n"
                . "(3) Rechtliche Pflichttexte (z. B. Impressum, Datenschutzerklärung) erstellt der Auftraggeber oder lässt sie erstellen. Der Auftragnehmer setzt sie technisch um, eine Rechtsberatung erfolgt nicht."],
            ['key' => 'gewaehrleistung', 'title' => 'Gewährleistung', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer leistet Gewähr dafür, dass die Leistung bei Abnahme die vereinbarte Beschaffenheit hat. Bei Mängeln hat der Auftragnehmer zunächst das Recht zur Nacherfüllung.\n\n"
                . "(2) {gewaehrleistung}\n\n"
                . "(3) Keine Mängel sind insbesondere Störungen, die auf Änderungen durch den Auftraggeber oder Dritte, auf nach der Abnahme erschienene Updates von Browsern, Betriebssystemen oder Drittkomponenten oder auf die Hosting-Umgebung zurückgehen."],
            ['key' => 'haftung', 'title' => 'Haftung', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer haftet unbeschränkt bei Vorsatz und grober Fahrlässigkeit, bei Verletzung von Leben, Körper oder Gesundheit, nach dem Produkthaftungsgesetz sowie im Umfang einer übernommenen Garantie.\n\n"
                . "(2) Bei leichter Fahrlässigkeit haftet der Auftragnehmer nur bei Verletzung einer wesentlichen Vertragspflicht, deren Erfüllung die ordnungsgemäße Durchführung des Vertrags überhaupt erst ermöglicht und auf deren Einhaltung der Auftraggeber regelmäßig vertrauen darf. Die Haftung ist dann auf den vertragstypischen, vorhersehbaren Schaden begrenzt.\n\n"
                . "(3) Für den Verlust von Daten haftet der Auftragnehmer nur in dem Umfang, der bei ordnungsgemäßer, regelmäßiger Datensicherung durch den Auftraggeber entstanden wäre, es sei denn, die Datensicherung ist ausdrücklich Teil der vereinbarten Leistung."],
            ['key' => 'hosting', 'title' => 'Hosting, Domains und Drittanbieter', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) {hosting}\n\n"
                . "(2) Domains werden auf den Namen des Auftraggebers registriert, soweit nichts anderes vereinbart ist.\n\n"
                . "(3) Für Verfügbarkeit und Leistungen von Hosting-Anbietern und sonstigen Drittanbietern ist der Auftragnehmer nicht verantwortlich, soweit er diese nicht selbst als eigene Leistung schuldet."],
            ['key' => 'betreuung', 'title' => 'Betreuung und Wartung', 'types' => 'care,combo', 'default_on' => 1, 'body' =>
                "(1) Der Auftragnehmer betreut die Lösung „{projekt}“ ab {betreuung}. Die Betreuung umfasst:\n\n"
                . "- regelmäßige Sicherheits- und Software-Updates der eingesetzten Systeme\n- Überwachung der Erreichbarkeit und Fehlerbehebung\n- regelmäßige Datensicherungen, soweit technisch beim Hosting möglich\n- kleine Änderungen und Support im Umfang von {stunden_inklusive} Stunden pro Monat\n\n"
                . "(2) Anfragen werden werktags in der Regel innerhalb von {reaktionszeit} bearbeitet. Eine bestimmte Verfügbarkeit der Lösung wird nicht zugesagt.\n\n"
                . "(3) Nicht genutzte Inklusivstunden verfallen am Monatsende. Darüber hinausgehende Leistungen werden nach Aufwand mit {stundensatz} je Stunde berechnet.\n\n"
                . "(4) Die Betreuungspauschale beträgt {monatspreis} pro Monat und wird monatlich im Voraus berechnet."],
            ['key' => 'laufzeit', 'title' => 'Laufzeit und Kündigung', 'types' => 'care,combo', 'default_on' => 1, 'body' =>
                "(1) Die Betreuung beginnt mit dem in {§betreuung} genannten Zeitpunkt und hat eine Mindestlaufzeit von {mindestlaufzeit}. Danach verlängert sie sich auf unbestimmte Zeit.\n\n"
                . "(2) Nach Ablauf der Mindestlaufzeit kann die Betreuung von beiden Seiten mit einer Frist von {kuendigungsfrist} zum Monatsende gekündigt werden.\n\n"
                . "(3) Das Recht zur außerordentlichen Kündigung aus wichtigem Grund bleibt unberührt. Kündigungen bedürfen der Textform."],
            ['key' => 'kuendigung_werk', 'title' => 'Vorzeitige Beendigung des Projekts', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "Kündigt der Auftraggeber den Vertrag vor Fertigstellung, gilt § 648 BGB. Bereits erbrachte Leistungen werden vergütet; der Auftragnehmer kann darüber hinaus die vereinbarte Vergütung abzüglich ersparter Aufwendungen verlangen."],
            ['key' => 'datenschutz', 'title' => 'Datenschutz', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Beide Parteien beachten die geltenden Datenschutzvorschriften, insbesondere die DSGVO.\n\n"
                . "(2) Soweit der Auftragnehmer im Rahmen der Leistungen personenbezogene Daten im Auftrag des Auftraggebers verarbeitet (z. B. bei Betreuung, Hosting oder Zugriff auf Kundendaten), schließen die Parteien einen gesonderten Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO."],
            ['key' => 'vertraulichkeit', 'title' => 'Vertraulichkeit', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "Die Parteien behandeln alle ihnen im Rahmen der Zusammenarbeit bekannt werdenden vertraulichen Informationen der anderen Partei, insbesondere Geschäftsgeheimnisse und Zugangsdaten, auch nach Vertragsende vertraulich."],
            ['key' => 'referenz', 'title' => 'Referenznennung', 'types' => 'project,combo', 'default_on' => 1, 'body' =>
                "Der Auftragnehmer darf den Auftraggeber und das Projekt nach Fertigstellung mit Namen, Logo und Abbildungen der Lösung als Referenz nennen, z. B. auf seiner Website. Der Auftraggeber kann dem jederzeit in Textform widersprechen; vertrauliche Inhalte werden nicht gezeigt."],
            ['key' => 'schluss', 'title' => 'Schlussbestimmungen', 'types' => 'project,care,combo', 'default_on' => 1, 'body' =>
                "(1) Änderungen und Ergänzungen dieses Vertrags bedürfen der Textform. Dies gilt auch für die Änderung dieser Klausel.\n\n"
                . "(2) Es gilt das Recht der Bundesrepublik Deutschland.\n\n"
                . "(3) {gerichtsstand}\n\n"
                . "(4) Sollten einzelne Bestimmungen dieses Vertrags unwirksam sein oder werden, bleibt die Wirksamkeit der übrigen Bestimmungen unberührt. An die Stelle der unwirksamen Bestimmung tritt die gesetzliche Regelung."],
        ];
    }

    /** Startwerte eines neuen Vertrags */
    public static function data(string $type): array
    {
        return [
            'title' => self::TYPES[$type]['title'] ?? 'Vertrag',
            'b2b' => 1,
            'client' => ['company' => '', 'name' => '', 'address' => '', 'email' => ''],
            'items' => [['title' => 'Konzeption', 'text' => 'Analyse der Abläufe, Struktur und Inhaltsplanung auf Grundlage des Erstgesprächs', 'price' => '']],
            'pricing' => 'fixed',
            'rate' => '80',
            'estimate' => '',
            'payments' => [['label' => 'Bei Auftragserteilung', 'percent' => '50'], ['label' => 'Nach Abnahme', 'percent' => '50']],
            'payment_days' => '14',
            'start_date' => '',
            'due_date' => '',
            'feedback_days' => '5',
            'rounds' => '2',
            'acceptance_days' => '10',
            'rights' => 'einfaches',
            'source_code' => 'yes',
            'warranty' => 'b2b12',
            'hosting' => 'client',
            'care_start' => 'der Abnahme',
            'care_price' => '',
            'care_hours' => '1',
            'care_reaction' => 'zwei Werktagen',
            'care_min' => '12 Monaten',
            'care_notice' => 'drei Monaten',
            'place' => 'Dillenburg',
            'clauses' => [],      // key => 1/0 (aktiv)
            'overrides' => [],    // key => eigener Text nur für diesen Vertrag
            'note' => '',
        ];
    }
}
