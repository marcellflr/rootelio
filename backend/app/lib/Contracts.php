<?php
declare(strict_types=1);

/** Verträge: Anlegen, Zusammensetzen aus Bausteinen, PDF, Festschreiben. */
final class Contracts
{
    public const STATUSES = ['draft' => 'Entwurf', 'final' => 'Festgeschrieben', 'signed' => 'Unterschrieben', 'cancelled' => 'Storniert'];

    public static function seedClauses(): void
    {
        if ((int)Db::value('SELECT COUNT(*) FROM contract_clauses') > 0) return;
        foreach (ContractDefaults::clauses() as $i => $c) {
            Db::insert('contract_clauses', ['ckey' => $c['key'], 'title' => $c['title'], 'types' => $c['types'], 'default_on' => $c['default_on'],
                'body' => $c['body'], 'sort' => $i * 10, 'updated_at' => now()]);
        }
    }

    public static function create(array $project, string $type, array $u): int
    {
        self::seedClauses();
        $data = ContractDefaults::data($type);
        $c = $project['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$project['customer_id']]) : null;
        if ($c) $data['client'] = ['company' => $c['company'], 'name' => $c['name'], 'address' => (string)$c['address'], 'email' => $c['email']];
        $data['start_date'] = (string)($project['start_date'] ?? '');
        $data['due_date'] = (string)($project['due_date'] ?? '');
        foreach (self::library() as $cl) {
            $data['clauses'][$cl['ckey']] = in_array($type, explode(',', $cl['types']), true) ? (int)$cl['default_on'] : 0;
        }
        $ref = Tickets::nextRef('V', 'contracts', 3);
        $id = Db::insert('contracts', [
            'ref' => $ref, 'project_id' => (int)$project['id'], 'type' => $type, 'status' => 'draft',
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'created_by' => (int)$u['id'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        Activity::log('contract', 'project', (int)$project['id'], "$ref angelegt");
        return $id;
    }

    /** Vertrag aus einem angenommenen Angebot: Positionen und Projekt übernehmen */
    public static function fromOffer(array $offer, array $project, array $u): int
    {
        $id = self::create($project, 'project', $u);
        $c = Db::one('SELECT * FROM contracts WHERE id = ?', [$id]);
        $d = self::data($c);
        $d['title'] = $offer['title'] ?: $d['title'];
        $d['items'] = array_map(fn($it) => ['title' => (string)$it['title'], 'text' => (string)$it['text'],
            'price' => number_format(Docs::lineCents($it) / 100, 2, ',', '')], $offer['items']);
        $d['pricing'] = 'fixed';
        $d['note'] = trim(($d['note'] ?? '') . "\nGrundlage: Angebot {$offer['ref']}" . ($offer['accepted_at'] ? ' vom ' . format_date($offer['accepted_at']) : '') . '.');
        Db::update('contracts', ['data' => json_encode($d, JSON_UNESCAPED_UNICODE), 'updated_at' => now()], $id);
        return $id;
    }

    public static function library(): array
    {
        return Db::all('SELECT * FROM contract_clauses ORDER BY sort, id');
    }

    public static function data(array $contract): array
    {
        return array_replace(ContractDefaults::data($contract['type']), json_decode((string)$contract['data'], true) ?: []);
    }

    /* ───────── Werte für Platzhalter ───────── */

    public static function money(float $v): string
    {
        return number_format($v, 2, ',', '.') . ' €';
    }

    private static function num(string $v): float
    {
        $v = str_replace(['€', ' ', '.'], '', $v);
        return (float)str_replace(',', '.', $v);
    }

    public static function itemsTotal(array $d): float
    {
        return array_sum(array_map(fn($i) => self::num((string)($i['price'] ?? '')), $d['items']));
    }

    public static function vars(array $contract, array $d): array
    {
        $g = SiteContent::page('global');
        $client = trim(($d['client']['company'] ?: $d['client']['name']));
        $date = fn($s) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$s) ? date('d.m.Y', strtotime($s)) : 'einen gemeinsam festzulegenden Termin';
        $total = self::itemsTotal($d);
        $items = [];
        foreach ($d['items'] as $i => $it) {
            $line = '- ' . trim((string)$it['title']);
            if (trim((string)$it['text']) !== '') $line .= ': ' . trim((string)$it['text']);
            if ($d['pricing'] === 'fixed' && trim((string)$it['price']) !== '') $line .= ' (' . self::money(self::num((string)$it['price'])) . ')';
            $items[] = $line;
        }
        $pay = [];
        foreach ($d['payments'] as $p) {
            $pct = self::num((string)$p['percent']);
            $pay[] = '- ' . trim((string)$p['label']) . ': ' . rtrim(rtrim(number_format($pct, 1, ',', ''), '0'), ',') . ' %'
                . ($d['pricing'] === 'fixed' && $total > 0 ? ' (' . self::money($total * $pct / 100) . ')' : '');
        }
        $rate = self::money(self::num((string)$d['rate']));
        $verguetung = $d['pricing'] === 'fixed'
            ? 'Für die Leistungen nach dem Leistungsumfang erhält der Auftragnehmer einen Festpreis von ' . self::money($total) . '.'
            : 'Die Leistungen werden nach tatsächlichem Aufwand mit ' . $rate . ' je Stunde berechnet' . (trim((string)$d['estimate']) !== '' ? '. Der Aufwand wird auf etwa ' . trim((string)$d['estimate']) . ' geschätzt; die Schätzung ist unverbindlich. Zeichnet sich eine Überschreitung um mehr als 15 % ab, informiert der Auftragnehmer den Auftraggeber rechtzeitig vorher' : '') . '.';
        $small = Settings::get('company_tax_mode', 'small') === 'small';
        return [
            'auftraggeber' => $client ?: 'der Auftraggeber',
            'auftragnehmer' => trim($g['owner'] . ', ROOTELIO'),
            'projekt' => (string)Db::value('SELECT title FROM projects WHERE id = ?', [$contract['project_id']]) ?: $d['title'],
            'leistungen' => $items ? implode("\n", $items) : '- (Leistungen noch eintragen)',
            'verguetung' => $verguetung,
            'zahlungsplan' => $d['pricing'] === 'fixed' ? ($pay ? implode("\n", $pay) : '- vollständig nach Abnahme') : '- monatlich nach tatsächlichem Aufwand, mit Aufstellung der Stunden',
            'zahlungsziel' => (string)(int)$d['payment_days'],
            'startdatum' => $date($d['start_date']),
            'zieldatum' => $date($d['due_date']),
            'feedbackfrist' => (string)(int)$d['feedback_days'],
            'freigaberunden' => self::words((int)$d['rounds']),
            'abnahmefrist' => (string)(int)$d['acceptance_days'],
            'nutzungsrecht' => $d['rights'] === 'ausschliessliches' ? 'ausschließliches' : 'einfaches',
            'quellcode' => $d['source_code'] === 'yes'
                ? 'Der Auftragnehmer übergibt dem Auftraggeber nach vollständiger Zahlung auf Wunsch den Quellcode der kundenspezifisch erstellten Teile in einem gängigen Format.'
                : 'Eine Herausgabe des Quellcodes ist nicht geschuldet; sie kann gesondert vereinbart werden.',
            'gewaehrleistung' => match ($d['warranty']) {
                'b2b12' => 'Mängelansprüche verjähren in zwölf Monaten ab Abnahme. Dies gilt nicht für Ansprüche aus Vorsatz, grober Fahrlässigkeit, Verletzung von Leben, Körper oder Gesundheit sowie bei arglistig verschwiegenen Mängeln; hierfür gelten die gesetzlichen Fristen.',
                default => 'Für Mängelansprüche gelten die gesetzlichen Verjährungsfristen.',
            },
            'stundensatz' => $rate,
            'hosting' => match ($d['hosting']) {
                'provider' => 'Der Auftragnehmer stellt das Hosting über einen Anbieter seiner Wahl mit Serverstandort in Deutschland bereit. Kosten und Umfang ergeben sich aus der Vergütung bzw. der Betreuungspauschale.',
                default => 'Das Hosting erfolgt beim Auftraggeber bzw. bei einem vom Auftraggeber beauftragten Anbieter. Der Auftraggeber stellt die erforderlichen Zugänge bereit.',
            },
            'betreuung' => trim((string)$d['care_start']) ?: 'der Abnahme',
            'monatspreis' => self::money(self::num((string)$d['care_price'])),
            'stunden_inklusive' => rtrim(rtrim(number_format(self::num((string)$d['care_hours']), 1, ',', ''), '0'), ','),
            'reaktionszeit' => trim((string)$d['care_reaction']),
            'mindestlaufzeit' => trim((string)$d['care_min']),
            'kuendigungsfrist' => trim((string)$d['care_notice']),
            'gerichtsstand' => !empty($d['b2b'])
                ? 'Sind beide Parteien Kaufleute, juristische Personen des öffentlichen Rechts oder öffentlich-rechtliche Sondervermögen, ist Gerichtsstand ' . trim((string)$d['place'] ?: 'Dillenburg') . '.'
                : 'Es gelten die gesetzlichen Gerichtsstände.',
            'umsatzsteuer' => $small ? 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet (Kleinunternehmerregelung).' : 'Alle Beträge verstehen sich zuzüglich der gesetzlichen Umsatzsteuer.',
        ];
    }

    private static function words(int $n): string
    {
        return [0 => 'keine', 1 => 'eine', 2 => 'zwei', 3 => 'drei', 4 => 'vier', 5 => 'fünf'][$n] ?? (string)$n;
    }

    /**
     * Setzt den Vertrag zusammen.
     * @return array{title:string, parties:array, sections:list<array{no:int,title:string,body:string}>, warnings:list<string>}
     */
    public static function compose(array $contract): array
    {
        if ($contract['snapshot']) return json_decode((string)$contract['snapshot'], true);
        $d = self::data($contract);
        $vars = self::vars($contract, $d);
        $active = [];
        foreach (self::library() as $cl) {
            if (!empty($d['clauses'][$cl['ckey']])) $active[] = $cl;
        }
        $numbers = [];
        foreach ($active as $i => $cl) $numbers[$cl['ckey']] = $i + 1;
        $sections = [];
        foreach ($active as $i => $cl) {
            $body = trim((string)($d['overrides'][$cl['ckey']] ?? '')) !== '' ? (string)$d['overrides'][$cl['ckey']] : (string)$cl['body'];
            $body = preg_replace_callback('/\{§([a-z_]+)\}/', fn($m) => isset($numbers[$m[1]]) ? '§ ' . $numbers[$m[1]] : 'den Regelungen dieses Vertrags', $body) ?? $body;
            $body = preg_replace_callback('/\{([a-z_]+)\}/', fn($m) => $vars[$m[1]] ?? $m[0], $body) ?? $body;
            $sections[] = ['no' => $i + 1, 'title' => $cl['title'], 'body' => $body];
        }
        $g = SiteContent::page('global');
        $warnings = [];
        if (empty($d['b2b'])) $warnings[] = 'Der Kunde ist Verbraucher: Diese Bausteine sind für Unternehmer gedacht. Bei Verbrauchern gelten u. a. eine Widerrufsbelehrung (bei Abschluss außerhalb von Geschäftsräumen oder per Fernkommunikation), die gesetzliche Gewährleistung und Grenzen bei Abnahme- und Haftungsklauseln. Unbedingt anwaltlich prüfen lassen.';
        if ($d['pricing'] === 'fixed') {
            $sum = array_sum(array_map(fn($p) => self::num((string)$p['percent']), $d['payments']));
            if ($d['payments'] && abs($sum - 100) > 0.01) $warnings[] = 'Der Zahlungsplan ergibt ' . rtrim(rtrim(number_format($sum, 1, ',', ''), '0'), ',') . ' % statt 100 %.';
            if (self::itemsTotal($d) <= 0) $warnings[] = 'Es ist noch kein Preis bei den Leistungen eingetragen.';
        }
        if (in_array($contract['type'], ['care', 'combo'], true) && self::num((string)$d['care_price']) <= 0) $warnings[] = 'Die monatliche Betreuungspauschale fehlt.';
        if (trim($d['client']['company'] . $d['client']['name']) === '' || trim((string)$d['client']['address']) === '') $warnings[] = 'Name und Anschrift des Auftraggebers vervollständigen.';
        foreach ($sections as $s) if (preg_match('/\{[a-z_]+\}/', $s['body'], $m)) $warnings[] = "Unbekannter Platzhalter {$m[0]} in „{$s['title']}“.";

        return [
            'ref' => $contract['ref'],
            'title' => $d['title'],
            'parties' => [
                'contractor' => array_values(array_filter([$g['owner'], 'ROOTELIO', $g['street'], $g['city'], $g['email']])),
                'client' => array_values(array_filter(array_merge([$d['client']['company'], $d['client']['name']], preg_split('/\R/', (string)$d['client']['address']) ?: [], [$d['client']['email']]), fn($x) => trim((string)$x) !== '')),
            ],
            'place' => trim((string)$d['place']) ?: 'Dillenburg',
            'note' => trim((string)$d['note']),
            'sections' => $sections,
            'warnings' => $warnings,
        ];
    }

    /* ───────── PDF ───────── */

    public static function pdf(array $doc): string
    {
        $pdf = new Pdf();
        $pdf->title = $doc['title'] . ' ' . $doc['ref'];
        $ink = [29, 29, 31];
        $grey = [110, 110, 115];
        $accent = [42, 102, 87];
        $L = 25.0; $R = 185.0; $W = $R - $L; $bottom = 270.0;
        $y = 0.0;
        $footer = function () use ($pdf, $doc, $grey, $L, $R) {
            $pdf->font(false, 8);
            $pdf->color($grey);
            $pdf->text($L, 287, 'ROOTELIO · ' . $doc['title'] . ' · ' . $doc['ref']);
            $pdf->textRight($R, 287, 'Seite ' . $pdf->pageNo() . ' von ' . Pdf::NB);
        };
        $newPage = function () use (&$y, $pdf, $footer) {
            if ($y > 0) $pdf->addPage();
            $footer();
            $y = 25.0;
        };
        $need = function (float $h) use (&$y, $bottom, $newPage) { if ($y + $h > $bottom) $newPage(); };
        $newPage();

        // Kopf
        $pdf->font(true, 9);
        $pdf->color($accent);
        $pdf->text($L, $y, 'ROOTELIO');
        $pdf->font(false, 9);
        $pdf->color($grey);
        $pdf->textRight($R, $y, $doc['ref']);
        $y += 14;
        $pdf->font(true, 17);
        $pdf->color($ink);
        foreach ($pdf->wrap($doc['title'], $W) as $line) { $pdf->text($L, $y, $line); $y += 7.5; }
        $y += 6;

        // Parteien
        $pdf->font(false, 9.5);
        $pdf->color($grey);
        $pdf->text($L, $y, 'zwischen');
        $y += 5.5;
        $col = function (array $lines, string $role, float $x, float $y0) use ($pdf, $ink, $grey): float {
            $pdf->font(true, 10);
            $pdf->color($ink);
            foreach ($lines as $i => $l) { if ($i === 1) $pdf->font(false, 10); $pdf->text($x, $y0, $l); $y0 += 5; }
            $pdf->font(false, 9);
            $pdf->color($grey);
            $pdf->text($x, $y0 + 1, '– ' . $role . ' –');
            return $y0 + 6;
        };
        $y1 = $col($doc['parties']['client'] ?: ['(Auftraggeber)'], 'Auftraggeber', $L, $y);
        $y2 = $col($doc['parties']['contractor'], 'Auftragnehmer', $L + 85, $y);
        $y = max($y1, $y2) + 8;
        $pdf->line($L, $y - 3, $R, $y - 3, [210, 210, 215]);
        $y += 4;

        // Paragrafen
        foreach ($doc['sections'] as $s) {
            $need(18);
            $pdf->font(true, 11);
            $pdf->color($ink);
            $pdf->text($L, $y, '§ ' . $s['no'] . '  ' . $s['title']);
            $y += 7;
            foreach (preg_split('/\n\s*\n/', trim($s['body'])) ?: [] as $para) {
                foreach (preg_split('/\R/', trim($para)) ?: [] as $raw) {
                    $isItem = str_starts_with(trim($raw), '- ');
                    $text = $isItem ? trim(substr(trim($raw), 2)) : trim($raw);
                    $x = $isItem ? $L + 5 : $L;
                    $pdf->font(false, 10);
                    $lines = $pdf->wrap($text, $R - $x);
                    foreach ($lines as $k => $line) {
                        $need(5);
                        $pdf->color($ink);
                        if ($isItem && $k === 0) $pdf->text($L + 1, $y, '•');
                        $pdf->text($x, $y, $line);
                        $y += 4.9;
                    }
                }
                $y += 2.4;
            }
            $y += 3;
        }
        if ($doc['note'] !== '') {
            $need(20);
            $pdf->font(true, 10);
            $pdf->text($L, $y, 'Ergänzende Vereinbarungen');
            $y += 6;
            $pdf->font(false, 10);
            foreach ($pdf->wrap($doc['note'], $W) as $line) { $need(5); $pdf->text($L, $y, $line); $y += 4.9; }
            $y += 4;
        }

        // Unterschriften
        $need(45);
        $y += 14;
        foreach ([[$L, 'Auftraggeber'], [$L + 85, 'Auftragnehmer']] as [$x, $role]) {
            $pdf->font(false, 9);
            $pdf->color($grey);
            $pdf->text($x, $y, $doc['place'] . ', den ______________');
            $pdf->line($x, $y + 18, $x + 70, $y + 18, [120, 120, 125], 0.3);
            $pdf->text($x, $y + 23, 'Unterschrift ' . $role);
        }
        return $pdf->output();
    }

    /** Festschreiben: Text einfrieren, PDF in den Projektdateien ablegen */
    public static function finalize(array $contract, array $u): void
    {
        $doc = self::compose($contract);
        $doc['warnings'] = [];
        $doc['finalized_at'] = date('d.m.Y');
        $pdf = self::pdf($doc);
        $name = $contract['ref'] . ' - ' . preg_replace('/[^\p{L}\p{N} .,&+-]/u', '', $doc['title']) . '.pdf';
        Files::store('project', (int)$contract['project_id'], $name, 'application/pdf', $pdf, (int)$u['id']);
        Db::update('contracts', ['status' => 'final', 'snapshot' => json_encode($doc, JSON_UNESCAPED_UNICODE), 'finalized_at' => now(), 'updated_at' => now()], (int)$contract['id']);
        Activity::log('contract', 'project', (int)$contract['project_id'], $contract['ref'] . ' festgeschrieben');
        Projects::touch((int)$contract['project_id']);
    }
}
