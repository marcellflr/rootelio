<?php
declare(strict_types=1);

/** Gemeinsames für Angebote und Rechnungen: Positionen, Summen (in Cent), Firmendaten, PDF-Layout (DIN 5008). */
final class Docs
{
    public const UNITS = ['pauschal', 'Std.', 'Stk.', 'Monat', 'Seite'];

    /** Firmendaten für Belege */
    public const COMPANY_FIELDS = [
        'company_name' => ['Firmenname', 'ROOTELIO'],
        'company_owner' => ['Inhaber', ''],
        'company_street' => ['Straße', ''],
        'company_city' => ['PLZ und Ort', ''],
        'company_email' => ['E-Mail', ''],
        'company_phone' => ['Telefon', ''],
        'company_web' => ['Website', 'rootelio.de'],
        'company_tax_id' => ['Steuernummer oder USt-IdNr.', ''],
        'company_bank' => ['Bank', ''],
        'company_iban' => ['IBAN', ''],
        'company_bic' => ['BIC', ''],
    ];

    public static function company(): array
    {
        $g = class_exists('SiteContent') ? SiteContent::page('global') : [];
        $out = [];
        foreach (self::COMPANY_FIELDS as $k => [, $def]) $out[$k] = Settings::get($k, '');
        // Vorbelegung aus den Website-Angaben, solange nichts eingetragen ist
        $out['company_name'] = $out['company_name'] ?: 'ROOTELIO';
        $out['company_owner'] = $out['company_owner'] ?: (string)($g['owner'] ?? '');
        $out['company_street'] = $out['company_street'] ?: (string)($g['street'] ?? '');
        $out['company_city'] = $out['company_city'] ?: (string)($g['city'] ?? '');
        $out['company_email'] = $out['company_email'] ?: (string)($g['email'] ?? '');
        $out['company_web'] = $out['company_web'] ?: 'rootelio.de';
        return $out;
    }

    public static function taxMode(): string
    {
        return Settings::get('company_tax_mode', 'small') === 'regular' ? '19' : 'small';
    }

    public static function num(mixed $v): float
    {
        if (is_int($v) || is_float($v)) return (float)$v;
        $v = trim(str_replace(['€', ' '], '', (string)$v));
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $v)) $v = str_replace('.', '', $v); // 1.234,56
        return (float)str_replace(',', '.', $v);
    }

    /** Positionen aus einem Formular bereinigen */
    public static function itemsFromPost(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r) || !empty($r['_delete'])) continue;
            $title = mb_substr(trim((string)($r['title'] ?? '')), 0, 200);
            if ($title === '' && trim((string)($r['price'] ?? '')) === '') continue;
            $out[] = [
                'title' => $title,
                'text' => mb_substr(trim(str_replace("\r\n", "\n", (string)($r['text'] ?? ''))), 0, 2000),
                'qty' => round(self::num($r['qty'] ?? 1) ?: 1, 2),
                'unit' => mb_substr(trim((string)($r['unit'] ?? 'pauschal')), 0, 20) ?: 'pauschal',
                'price' => round(self::num($r['price'] ?? 0), 2),
            ];
        }
        return $out;
    }

    public static function lineCents(array $it): int
    {
        return (int)round((float)$it['qty'] * (float)$it['price'] * 100);
    }

    /** @return array{net_total:float,tax_total:float,gross_total:float} */
    public static function totals(array $items, string $taxMode): array
    {
        $net = array_sum(array_map([self::class, 'lineCents'], $items));
        $tax = $taxMode === 'small' ? 0 : (int)round($net * (int)$taxMode / 100);
        return ['net_total' => (float)($net / 100), 'tax_total' => (float)($tax / 100), 'gross_total' => (float)(($net + $tax) / 100)];
    }

    public static function money(float $v): string
    {
        return number_format($v, 2, ',', '.') . ' €';
    }

    public static function qty(float $q): string
    {
        return rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',');
    }

    /**
     * Beleg als PDF.
     * @param array $d [kind, title, number, date, rows => [[label,value]], recipient => lines, intro, items, tax_mode,
     *                 totals, deductions => [[label, amount]], amount_due, terms, issuer => company()]
     */
    public static function pdf(array $d): string
    {
        $co = $d['issuer'];
        $pdf = new Pdf();
        $pdf->title = $d['title'] . ' ' . $d['number'];
        $ink = [29, 29, 31]; $grey = [110, 110, 115]; $accent = [42, 102, 87]; $rule = [210, 210, 215];
        $L = 25.0; $R = 190.0; $bottom = 262.0;
        $y = 0.0;
        $footer = function () use ($pdf, $co, $grey, $L, $R) {
            $pdf->line($L, 271, $R, 271, [225, 225, 230]);
            $pdf->font(false, 7.5); $pdf->color($grey);
            $c1 = array_filter([$co['company_name'] . ($co['company_owner'] ? ' · Inh. ' . $co['company_owner'] : ''), $co['company_street'], $co['company_city']]);
            $c2 = array_filter([$co['company_email'], $co['company_phone'], $co['company_web']]);
            $c3 = array_filter([$co['company_tax_id'] ? 'St.-Nr./USt-IdNr.: ' . $co['company_tax_id'] : '', $co['company_bank'], $co['company_iban'] ? 'IBAN ' . $co['company_iban'] : '', $co['company_bic'] ? 'BIC ' . $co['company_bic'] : '']);
            foreach ([[$L, $c1], [$L + 58, $c2], [$L + 112, $c3]] as [$x, $lines]) {
                $yy = 275.0;
                foreach ($lines as $l) { $pdf->text($x, $yy, $l); $yy += 3.4; }
            }
            $pdf->textRight($R, 291, 'Seite ' . $pdf->pageNo() . ' von ' . Pdf::NB);
        };
        $newPage = function () use (&$y, $pdf, $footer) {
            if ($y > 0) $pdf->addPage();
            $footer();
            $y = 25.0;
        };
        $need = function (float $h) use (&$y, $bottom, $newPage) { if ($y + $h > $bottom) $newPage(); };
        $newPage();

        // Briefkopf
        $pdf->font(true, 13); $pdf->color($accent);
        $pdf->text($L, 22, strtoupper($co['company_name']));
        // Absenderzeile + Anschrift (Fensterbereich DIN 5008)
        $pdf->font(false, 7); $pdf->color($grey);
        $pdf->text($L, 47, implode(' · ', array_filter([$co['company_name'], $co['company_street'], $co['company_city']])));
        $pdf->font(false, 10); $pdf->color($ink);
        $yy = 54.0;
        foreach ($d['recipient'] as $i => $l) { $pdf->font($i === 0, 10); $pdf->text($L, $yy, $l); $yy += 4.8; }
        // Infoblock rechts
        $yy = 47.0;
        foreach ($d['rows'] as [$label, $value]) {
            $pdf->font(false, 8.5); $pdf->color($grey); $pdf->text(130, $yy, $label);
            $pdf->font(true, 8.5); $pdf->color($ink); $pdf->textRight($R, $yy, (string)$value);
            $yy += 5;
        }
        $y = 100.0;
        $pdf->font(true, 15); $pdf->color($ink);
        $pdf->text($L, $y, $d['title'] . ($d['number'] ? ' ' . $d['number'] : ''));
        $y += 9;
        if (trim((string)$d['intro']) !== '') {
            $pdf->font(false, 10);
            foreach ($pdf->wrap(trim((string)$d['intro']), $R - $L) as $l) { $need(5); $pdf->text($L, $y, $l); $y += 4.9; }
            $y += 4;
        }

        // Positionen
        $cols = ['pos' => $L, 'title' => $L + 9, 'qty' => 128.0, 'unit' => 131.0, 'price' => 165.0, 'total' => $R];
        $header = function () use (&$y, $pdf, $cols, $grey, $rule, $L, $R) {
            $pdf->font(true, 8.5); $pdf->color($grey);
            $pdf->text($cols['pos'], $y, 'Pos.'); $pdf->text($cols['title'], $y, 'Leistung');
            $pdf->textRight($cols['qty'], $y, 'Menge'); $pdf->text($cols['unit'], $y, 'Einheit');
            $pdf->textRight($cols['price'], $y, 'Einzelpreis'); $pdf->textRight($cols['total'], $y, 'Gesamt');
            $y += 2.5; $pdf->line($L, $y, $R, $y, $rule); $y += 5;
        };
        $header();
        foreach ($d['items'] as $n => $it) {
            $pdf->font(false, 9.5);
            $tl = $pdf->wrap((string)$it['title'], 128 - 22 - $cols['title'] + $L);
            $pdf->font(false, 8.5);
            $dl = trim((string)$it['text']) !== '' ? $pdf->wrap((string)$it['text'], 128 - 22 - $cols['title'] + $L) : [];
            $h = count($tl) * 4.6 + count($dl) * 4 + 3;
            if ($y + $h > $bottom) { $newPage(); $header(); }
            $pdf->color($ink); $pdf->font(false, 9.5);
            $pdf->text($cols['pos'], $y, (string)($n + 1));
            $pdf->textRight($cols['qty'], $y, self::qty((float)$it['qty']));
            $pdf->text($cols['unit'], $y, (string)$it['unit']);
            $pdf->textRight($cols['price'], $y, self::money((float)$it['price']));
            $pdf->textRight($cols['total'], $y, self::money(self::lineCents($it) / 100));
            $pdf->font(true, 9.5);
            foreach ($tl as $l) { $pdf->text($cols['title'], $y, $l); $y += 4.6; }
            $pdf->font(false, 8.5); $pdf->color($grey);
            foreach ($dl as $l) { $pdf->text($cols['title'], $y, $l); $y += 4; }
            $y += 3;
        }
        $need(40);
        $pdf->line($L, $y - 1, $R, $y - 1, $rule); $y += 5;
        $sum = function (string $label, string $value, bool $bold = false) use (&$y, $pdf, $ink, $grey, $R) {
            $pdf->font($bold, $bold ? 10.5 : 9.5); $pdf->color($bold ? $ink : $grey);
            $pdf->textRight(160, $y, $label); $pdf->color($ink); $pdf->textRight($R, $y, $value); $y += $bold ? 6.5 : 5.2;
        };
        $t = $d['totals'];
        if ($d['tax_mode'] === 'small') {
            $sum('Gesamtbetrag', self::money($t['gross_total']), !$d['deductions']);
        } else {
            $sum('Summe netto', self::money($t['net_total']));
            $sum('zzgl. ' . $d['tax_mode'] . ' % USt.', self::money($t['tax_total']));
            $sum('Gesamtbetrag', self::money($t['gross_total']), !$d['deductions']);
        }
        foreach ($d['deductions'] as [$label, $amount]) $sum($label, '– ' . self::money(abs((float)$amount)));
        if ($d['deductions']) $sum('Noch zu zahlen', self::money((float)$d['amount_due']), true);
        $y += 3;
        if ($d['tax_mode'] === 'small') {
            $pdf->font(false, 8.5); $pdf->color($grey);
            $pdf->text($L, $y, 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet (Kleinunternehmerregelung).');
            $y += 7;
        }
        if (trim((string)$d['terms']) !== '') {
            $pdf->font(false, 9.5); $pdf->color($ink);
            foreach (preg_split('/\R/', trim((string)$d['terms'])) ?: [] as $para) {
                foreach ($pdf->wrap($para, $R - $L) as $l) { $need(5); $pdf->text($L, $y, $l); $y += 4.7; }
            }
        }
        return $pdf->output();
    }
}
