<?php
declare(strict_types=1);

/**
 * Rechnungen (Muster aus Pure Ice): Entwurf → festschreiben (lückenlose Nummer, Empfänger/Absender eingefroren,
 * PDF + SHA-256 archiviert, danach unveränderbar) → versenden → Zahlungen → Erinnerungen. Korrektur nur per Stornorechnung.
 */
final class Invoices
{
    public const TYPES = ['invoice' => 'Rechnung', 'deposit' => 'Anzahlungsrechnung', 'final' => 'Schlussrechnung', 'cancel' => 'Stornorechnung'];
    public const METHODS = ['transfer' => 'Überweisung', 'cash' => 'Bar', 'paypal' => 'PayPal', 'other' => 'Sonstiges'];
    public const STATES = ['draft' => 'Entwurf', 'open' => 'Offen', 'partial' => 'Teilweise bezahlt', 'overdue' => 'Überfällig', 'paid' => 'Bezahlt', 'cancelled' => 'Storniert', 'credit' => 'Storno'];

    public static function find(int $id): ?array
    {
        $i = Db::one('SELECT * FROM invoices WHERE id = ?', [$id]);
        return $i ? self::hydrate($i) : null;
    }

    public static function hydrate(array $i): array
    {
        foreach (['items', 'deductions', 'recipient', 'issuer'] as $k) $i[$k] = json_decode((string)($i[$k] ?? ''), true) ?: [];
        $i['open'] = round((float)$i['amount_due'] - (float)$i['paid_total'], 2);
        $i['state'] = self::state($i);
        return $i;
    }

    public static function state(array $i): string
    {
        if ($i['status'] === 'draft') return 'draft';
        if ($i['status'] === 'cancelled') return 'cancelled';
        if ($i['type'] === 'cancel') return 'credit';
        $open = round((float)$i['amount_due'] - (float)$i['paid_total'], 2);
        if ($open <= 0.004) return 'paid';
        if ($i['due_date'] && $i['due_date'] < date('Y-m-d')) return 'overdue';
        return (float)$i['paid_total'] > 0 ? 'partial' : 'open';
    }

    public static function create(array $d, array $u): int
    {
        $items = $d['items'] ?? [];
        $tax = $d['tax_mode'] ?? Docs::taxMode();
        $ded = $d['deductions'] ?? [];
        $id = Db::insert('invoices', [
            'type' => $d['type'] ?? 'invoice', 'status' => 'draft', 'customer_id' => $d['customer_id'] ?? null,
            'project_id' => $d['project_id'] ?? null, 'contract_id' => $d['contract_id'] ?? null, 'offer_id' => $d['offer_id'] ?? null,
            'ref_invoice_id' => $d['ref_invoice_id'] ?? null, 'title' => mb_substr((string)($d['title'] ?? ''), 0, 190),
            'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'deductions' => json_encode($ded, JSON_UNESCAPED_UNICODE),
            'tax_mode' => $tax, 'service_date' => mb_substr((string)($d['service_date'] ?? ''), 0, 100),
            'intro' => $d['intro'] ?? Settings::get('invoice_intro', 'vielen Dank für deinen Auftrag. Für die folgenden Leistungen stelle ich in Rechnung:'),
            'terms' => $d['terms'] ?? self::defaultTerms(), 'paid_total' => 0,
            'created_by' => (int)$u['id'], 'created_at' => now(), 'updated_at' => now(),
        ] + self::amounts($items, $tax, $ded));
        self::log($id, 'angelegt', self::TYPES[$d['type'] ?? 'invoice'] . ' als Entwurf');
        return $id;
    }

    public static function defaultTerms(): string
    {
        $days = (int)Settings::get('invoice_days', '14');
        return "Bitte überweise den Betrag innerhalb von $days Tagen unter Angabe der Rechnungsnummer.";
    }

    public static function amounts(array $items, string $tax, array $ded): array
    {
        $t = Docs::totals($items, $tax);
        $sub = array_sum(array_map(fn($x) => (int)round((float)$x['amount'] * 100), $ded)) / 100;
        return $t + ['amount_due' => round($t['gross_total'] - $sub, 2)];
    }

    public static function save(int $id, array $in): void
    {
        $i = self::find($id);
        if (!$i || $i['status'] !== 'draft') throw new RuntimeException('Nur Entwürfe lassen sich bearbeiten.');
        $items = Docs::itemsFromPost((array)($in['items'] ?? []));
        $tax = in_array($in['tax_mode'] ?? '', ['small', '19', '7'], true) ? $in['tax_mode'] : $i['tax_mode'];
        $ded = $i['type'] === 'final' ? self::depositDeductions($i) : $i['deductions'];
        Db::update('invoices', [
            'title' => mb_substr(trim((string)($in['title'] ?? '')), 0, 190), 'service_date' => mb_substr(trim((string)($in['service_date'] ?? '')), 0, 100),
            'intro' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['intro'] ?? ''))), 0, 3000),
            'terms' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['terms'] ?? ''))), 0, 3000),
            'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'tax_mode' => $tax, 'deductions' => json_encode($ded, JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ] + self::amounts($items, $tax, $ded), $id);
    }

    /** Für Schlussrechnungen: festgeschriebene, nicht stornierte Anzahlungsrechnungen desselben Projekts */
    public static function depositDeductions(array $i): array
    {
        if (!$i['project_id']) return [];
        $out = [];
        foreach (Db::all("SELECT number, invoice_date, gross_total FROM invoices WHERE project_id = ? AND type = 'deposit' AND status = 'final' AND id <> ? ORDER BY id",
            [$i['project_id'], $i['id']]) as $d) {
            $out[] = ['label' => 'abzgl. Anzahlung ' . $d['number'] . ' vom ' . format_date($d['invoice_date']), 'amount' => (float)$d['gross_total']];
        }
        return $out;
    }

    /** Rechnungsentwürfe aus dem Zahlungsplan eines Vertrags: Raten = Anzahlungen, letzte Rate = Schlussrechnung */
    public static function fromContract(array $contract, array $u): array
    {
        $d = Contracts::data($contract);
        if ($d['pricing'] !== 'fixed') throw new RuntimeException('Der Vertrag wird nach Aufwand abgerechnet – dafür „Stunden abrechnen“ im Projekt nutzen.');
        $items = array_map(fn($it) => ['title' => (string)$it['title'], 'text' => (string)$it['text'], 'qty' => 1, 'unit' => 'pauschal',
            'price' => round(Docs::num($it['price']), 2)], $d['items']);
        $total = Docs::totals($items, Docs::taxMode())['net_total'];
        if ($total <= 0) throw new RuntimeException('Im Vertrag sind keine Preise eingetragen.');
        $project = Db::one('SELECT * FROM projects WHERE id = ?', [$contract['project_id']]);
        $ids = [];
        $payments = $d['payments'] ?: [['label' => 'Nach Abnahme', 'percent' => '100']];
        foreach ($payments as $n => $p) {
            $last = $n === count($payments) - 1;
            $pct = Docs::num($p['percent']);
            if ($last) {
                $ids[] = self::create(['type' => count($payments) > 1 ? 'final' : 'invoice', 'customer_id' => $project['customer_id'], 'project_id' => $project['id'],
                    'contract_id' => $contract['id'], 'title' => "{$d['title']} ({$contract['ref']})", 'items' => $items,
                    'intro' => "vielen Dank für die gute Zusammenarbeit. Gemäß Vertrag {$contract['ref']} stelle ich die Leistungen in Rechnung" . (count($payments) > 1 ? ' (Schlussrechnung):' : ':')], $u);
            } else {
                $ids[] = self::create(['type' => 'deposit', 'customer_id' => $project['customer_id'], 'project_id' => $project['id'], 'contract_id' => $contract['id'],
                    'title' => "Anzahlung: {$p['label']}", 'items' => [['title' => 'Anzahlung ' . Docs::qty($pct) . ' % – ' . $p['label'],
                        'text' => "gemäß Zahlungsplan im Vertrag {$contract['ref']} („{$d['title']}“)", 'qty' => 1, 'unit' => 'pauschal', 'price' => round($total * $pct / 100, 2)]],
                    'service_date' => 'Anzahlung für das Projekt ' . $project['title'],
                    'intro' => "wie im Vertrag {$contract['ref']} vereinbart, stelle ich folgende Anzahlung in Rechnung:"], $u);
            }
        }
        Activity::log('invoice', 'project', (int)$project['id'], count($ids) . ' Rechnungsentwürfe aus ' . $contract['ref']);
        return $ids;
    }

    /** Rechnungsentwurf direkt aus einem Angebot */
    public static function fromOffer(array $o, array $u): int
    {
        return self::create(['type' => 'invoice', 'customer_id' => $o['customer_id'], 'project_id' => $o['project_id'], 'offer_id' => $o['id'],
            'title' => $o['title'], 'items' => $o['items'], 'tax_mode' => $o['tax_mode'],
            'intro' => "vielen Dank für deinen Auftrag. Gemäß Angebot {$o['ref']} stelle ich in Rechnung:"], $u);
    }

    /* ───────── Festschreiben ───────── */

    public static function missing(array $i): array
    {
        $m = [];
        $co = Docs::company();
        foreach (['company_name' => 'Firmenname', 'company_owner' => 'Inhaber', 'company_street' => 'Anschrift', 'company_city' => 'PLZ und Ort',
            'company_tax_id' => 'Steuernummer oder USt-IdNr.', 'company_iban' => 'IBAN'] as $k => $l) {
            if (trim((string)$co[$k]) === '') $m[] = "$l fehlt (Finanzen › Firmendaten)";
        }
        $c = $i['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$i['customer_id']]) : null;
        if (!$c) $m[] = 'Kein Kunde zugeordnet';
        elseif (trim((string)($c['company'] ?: $c['name'])) === '' || count(array_filter(preg_split('/\R/', (string)$c['address']) ?: [], 'trim')) < 2) $m[] = 'Anschrift des Kunden unvollständig (Straße und PLZ/Ort in der Kundenakte)';
        if (!array_filter($i['items'], fn($it) => trim((string)$it['title']) !== '')) $m[] = 'Keine Positionen';
        if (trim((string)$i['service_date']) === '' && $i['type'] !== 'cancel') $m[] = 'Leistungsdatum bzw. -zeitraum fehlt';
        if ((float)$i['gross_total'] <= 0 && $i['type'] !== 'cancel') $m[] = 'Rechnungsbetrag ist 0 €';
        return $m;
    }

    public static function nextNumber(): string
    {
        $prefix = Settings::get('invoice_prefix', 'RE-' . date('Y') . '-');
        $digits = max(1, (int)Settings::get('invoice_digits', '3'));
        $n = max(1, (int)Settings::get('invoice_next', '1'));
        foreach (Db::all('SELECT number FROM invoices WHERE number IS NOT NULL') as $r) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string)$r['number'], $mm)) $n = max($n, (int)$mm[1] + 1);
        }
        return $prefix . str_pad((string)$n, $digits, '0', STR_PAD_LEFT);
    }

    public static function finalize(int $id, ?string $date = null): array
    {
        $i = self::find($id);
        if (!$i || $i['status'] !== 'draft') throw new RuntimeException('Diese Rechnung ist schon festgeschrieben.');
        if ($i['type'] === 'final') {
            $i['deductions'] = self::depositDeductions($i);
            $i = array_merge($i, self::amounts($i['items'], $i['tax_mode'], $i['deductions']));
        }
        if ($m = self::missing($i)) throw new RuntimeException('Noch nicht vollständig: ' . implode(' · ', $m) . '.');
        $c = Db::one('SELECT * FROM customers WHERE id = ?', [$i['customer_id']]);
        $date = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');
        $days = max(0, (int)Settings::get('invoice_days', '14'));
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $number = self::nextNumber();
            Db::update('invoices', [
                'number' => $number, 'status' => 'final', 'invoice_date' => $date, 'finalized_at' => now(), 'updated_at' => now(),
                'due_date' => $i['type'] === 'cancel' ? null : date('Y-m-d', strtotime("$date +$days days")),
                'recipient' => json_encode(Offers::recipientLines($c), JSON_UNESCAPED_UNICODE), 'recipient_email' => $c['email'],
                'issuer' => json_encode(Docs::company(), JSON_UNESCAPED_UNICODE), 'deductions' => json_encode($i['deductions'], JSON_UNESCAPED_UNICODE),
                'net_total' => $i['net_total'], 'tax_total' => $i['tax_total'], 'gross_total' => $i['gross_total'], 'amount_due' => $i['amount_due'],
            ], $id);
            $fresh = self::find($id);
            $pdf = self::pdf($fresh);
            $fid = Files::store('invoice', $id, "$number.pdf", 'application/pdf', $pdf, Auth::user()['id'] ?? null);
            Db::update('invoices', ['file_id' => $fid, 'pdf_sha256' => hash('sha256', $pdf)], $id);
            preg_match('/(\d+)$/', $number, $mm);
            Settings::set('invoice_next', (string)((int)$mm[1] + 1));
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        if ($i['project_id']) Files::store('project', (int)$i['project_id'], "$number.pdf", 'application/pdf', $pdf, Auth::user()['id'] ?? null);
        self::log($id, 'festgeschrieben', "Nummer $number, PDF archiviert (SHA-256 " . substr(hash('sha256', $pdf), 0, 16) . '…)');
        return self::find($id);
    }

    public static function pdf(array $i): string
    {
        $c = $i['customer_id'] ? Db::one('SELECT ref, name FROM customers WHERE id = ?', [$i['customer_id']]) : null;
        $first = trim(explode(' ', trim((string)($c['name'] ?? '')))[0] ?? '');
        $bank = $i['issuer']['company_iban'] ?? '';
        $terms = trim((string)$i['terms']);
        if ($i['type'] !== 'cancel' && $bank) $terms .= "\nBankverbindung: " . trim(($i['issuer']['company_bank'] ?? '') . ' · IBAN ' . $bank . (($i['issuer']['company_bic'] ?? '') ? ' · BIC ' . $i['issuer']['company_bic'] : ''), ' ·') . "\nVerwendungszweck: " . ($i['number'] ?: 'Rechnungsnummer');
        return Docs::pdf([
            'title' => self::TYPES[$i['type']], 'number' => (string)$i['number'],
            'rows' => array_values(array_filter([['Rechnungsnummer', $i['number'] ?: 'Entwurf'], ['Rechnungsdatum', format_date($i['invoice_date'] ?: date('Y-m-d'))],
                $i['service_date'] ? ['Leistung', $i['service_date']] : null, $c ? ['Kundennummer', $c['ref']] : null,
                $i['due_date'] ? ['Zahlbar bis', format_date($i['due_date'])] : null])),
            'recipient' => $i['recipient'] ?: Offers::recipientLines($i['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$i['customer_id']]) : null),
            'intro' => ($first !== '' ? "Hallo $first,\n\n" : '') . $i['intro'], 'items' => $i['items'], 'tax_mode' => $i['tax_mode'],
            'totals' => ['net_total' => (float)$i['net_total'], 'tax_total' => (float)$i['tax_total'], 'gross_total' => (float)$i['gross_total']],
            'deductions' => array_map(fn($x) => [$x['label'], (float)$x['amount']], $i['deductions']), 'amount_due' => (float)$i['amount_due'],
            'terms' => $terms, 'issuer' => $i['issuer'] ?: Docs::company(),
        ]);
    }

    public static function storedPdf(array $i): ?string
    {
        if (!$i['file_id']) return null;
        $f = Db::one('SELECT data FROM files WHERE id = ?', [$i['file_id']]);
        return $f ? (string)$f['data'] : null;
    }

    public static function cancel(int $id, string $reason, array $u): int
    {
        $i = self::find($id);
        if (!$i || $i['status'] !== 'final' || $i['type'] === 'cancel') throw new RuntimeException('Nur festgeschriebene Rechnungen lassen sich stornieren.');
        if ((float)$i['paid_total'] > 0) throw new RuntimeException('Es sind schon Zahlungen erfasst – bitte zuerst die Zahlungen stornieren bzw. erstatten.');
        $items = array_map(fn($it) => array_merge($it, ['qty' => -abs((float)$it['qty'])]), $i['items']);
        $ded = array_map(fn($x) => array_merge($x, ['amount' => -(float)$x['amount']]), $i['deductions']);
        $sid = self::create(['type' => 'cancel', 'customer_id' => $i['customer_id'], 'project_id' => $i['project_id'], 'contract_id' => $i['contract_id'],
            'ref_invoice_id' => $id, 'title' => 'Storno ' . $i['number'], 'items' => $items, 'deductions' => $ded, 'tax_mode' => $i['tax_mode'],
            'service_date' => $i['service_date'], 'intro' => 'hiermit storniere ich die Rechnung ' . $i['number'] . ' vom ' . format_date($i['invoice_date']) . '.' . ($reason !== '' ? "\nGrund: $reason" : ''), 'terms' => ''], $u);
        self::finalize($sid);
        Db::update('invoices', ['status' => 'cancelled', 'updated_at' => now()], $id);
        Db::run('UPDATE time_entries SET invoice_id = NULL WHERE invoice_id = ?', [$id]);
        self::log($id, 'storniert', 'durch ' . Db::value('SELECT number FROM invoices WHERE id = ?', [$sid]) . ($reason !== '' ? " – $reason" : ''));
        return $sid;
    }

    public static function addPayment(int $id, float $amount, string $method, string $date, string $note = ''): void
    {
        $i = self::find($id);
        if (!$i || $i['status'] !== 'final' || $i['type'] === 'cancel') throw new RuntimeException('Zahlungen nur zu festgeschriebenen Rechnungen.');
        if ($amount <= 0) throw new RuntimeException('Bitte einen Betrag größer 0 eingeben.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) throw new RuntimeException('Bitte ein gültiges Zahlungsdatum (nicht in der Zukunft) angeben.');
        if (round($amount - $i['open'], 2) > 0.004) throw new RuntimeException('Der Betrag ist höher als der offene Betrag (' . Docs::money($i['open']) . ').');
        Db::insert('invoice_payments', ['invoice_id' => $id, 'amount' => round($amount, 2), 'method' => isset(self::METHODS[$method]) ? $method : 'transfer',
            'paid_on' => $date, 'note' => mb_substr($note, 0, 300), 'user_id' => Auth::user()['id'] ?? null, 'created_at' => now()]);
        self::recalc($id);
        self::log($id, 'zahlung', Docs::money($amount) . ' am ' . format_date($date) . ($note !== '' ? " ($note)" : ''));
    }

    public static function cancelPayment(int $paymentId): void
    {
        $p = Db::one('SELECT * FROM invoice_payments WHERE id = ? AND cancelled_at IS NULL', [$paymentId]);
        if (!$p) throw new RuntimeException('Zahlung nicht gefunden.');
        Db::run('UPDATE invoice_payments SET cancelled_at = ? WHERE id = ?', [now(), $paymentId]);
        self::recalc((int)$p['invoice_id']);
        self::log((int)$p['invoice_id'], 'zahlung storniert', Docs::money((float)$p['amount']) . ' vom ' . format_date($p['paid_on']));
    }

    private static function recalc(int $id): void
    {
        $sum = (float)Db::value('SELECT COALESCE(SUM(amount), 0) FROM invoice_payments WHERE invoice_id = ? AND cancelled_at IS NULL', [$id]);
        $last = Db::value('SELECT MAX(paid_on) FROM invoice_payments WHERE invoice_id = ? AND cancelled_at IS NULL', [$id]);
        $due = (float)Db::value('SELECT amount_due FROM invoices WHERE id = ?', [$id]);
        Db::update('invoices', ['paid_total' => round($sum, 2), 'paid_at' => ($sum > 0 && $sum >= $due - 0.004) ? $last : null, 'updated_at' => now()], $id);
    }

    public static function send(int $id, array $u, string $account, string $body, string $kind = 'invoice'): void
    {
        $i = self::find($id);
        if (!$i || $i['status'] === 'draft') throw new RuntimeException('Bitte die Rechnung zuerst festschreiben.');
        $to = $i['recipient_email'];
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Keine gültige E-Mail-Adresse beim Kunden.');
        $pdf = self::storedPdf($i) ?? self::pdf($i);
        $subject = ($kind === 'reminder' ? 'Zahlungserinnerung: ' : '') . self::TYPES[$i['type']] . ' ' . $i['number'];
        if (!Mailer::send($account, $to, $subject, $body, ['attachments' => [['name' => $i['number'] . '.pdf', 'type' => 'application/pdf', 'data' => $pdf]]])) {
            throw new RuntimeException('Senden fehlgeschlagen: ' . Mailer::$lastError);
        }
        Db::update('invoices', $kind === 'reminder' ? ['reminder_level' => (int)$i['reminder_level'] + 1, 'reminded_at' => now()] : ['sent_at' => now()], $id);
        self::log($id, $kind === 'reminder' ? 'erinnert' : 'gesendet', "an $to");
    }

    public static function mailText(array $i, string $kind = 'invoice'): string
    {
        $c = $i['customer_id'] ? Db::one('SELECT name FROM customers WHERE id = ?', [$i['customer_id']]) : null;
        $first = trim(explode(' ', trim((string)($c['name'] ?? '')))[0] ?? '') ?: 'zusammen';
        $me = Docs::company()['company_owner'];
        if ($kind === 'reminder') {
            return "Hallo $first,\n\nsicher ist es im Alltag untergegangen: Die " . self::TYPES[$i['type']] . " {$i['number']} vom " . format_date($i['invoice_date'])
                . ' über ' . Docs::money($i['open']) . ' war am ' . format_date($i['due_date']) . " fällig. Ich hänge sie dir noch einmal an.\n\n"
                . "Falls du schon überwiesen hast, betrachte diese Nachricht bitte als gegenstandslos.\n\nViele Grüße\n$me";
        }
        return "Hallo $first,\n\nanbei erhältst du die " . self::TYPES[$i['type']] . " {$i['number']} über " . Docs::money((float)$i['amount_due'])
            . ($i['due_date'] ? ', zahlbar bis ' . format_date($i['due_date']) : '') . ".\n\nVielen Dank für die Zusammenarbeit!\n\nViele Grüße\n$me";
    }

    /** Automatische Zahlungserinnerung (Cron, nur wenn eingeschaltet, nur tagsüber, nie doppelt am selben Tag) */
    public static function runReminders(): int
    {
        if (Settings::get('invoice_reminders', '0') !== '1' || (int)date('G') < 8 || (int)date('G') > 19) return 0;
        $after = max(1, (int)Settings::get('invoice_reminder_days', '7'));
        $n = 0;
        foreach (Db::all("SELECT * FROM invoices WHERE status = 'final' AND type <> 'cancel' AND reminders_off = 0 AND reminder_level < 2 AND due_date IS NOT NULL") as $row) {
            $i = self::hydrate($row);
            if ($i['state'] !== 'overdue' && $i['state'] !== 'partial') continue;
            if ($i['due_date'] > date('Y-m-d', strtotime("-$after days"))) continue;
            if ($i['reminded_at'] && $i['reminded_at'] > date('Y-m-d H:i:s', strtotime("-$after days"))) continue;
            try {
                self::send((int)$i['id'], ['id' => null], MailAccounts::systemKey(), self::mailText($i, 'reminder'), 'reminder');
                $n++;
            } catch (Throwable $ex) {
                error_log('[Erinnerung] ' . $ex->getMessage());
            }
        }
        return $n;
    }

    public static function log(int $id, string $action, string $detail): void
    {
        Db::insert('invoice_log', ['invoice_id' => $id, 'action' => $action, 'detail' => mb_substr($detail, 0, 500), 'user_id' => Auth::user()['id'] ?? null, 'created_at' => now()]);
    }

    /** Monatsexport für den Steuerberater: ZIP mit Rechnungsausgangsbuch, Zahlungen und allen PDFs */
    public static function exportMonth(string $ym): string
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) throw new RuntimeException('Ungültiger Monat');
        $from = "$ym-01"; $to = date('Y-m-t', strtotime($from));
        $rows = array_map([self::class, 'hydrate'], Db::all("SELECT * FROM invoices WHERE number IS NOT NULL AND invoice_date BETWEEN ? AND ? ORDER BY number", [$from, $to]));
        $csv = fn(array $lines) => "\xEF\xBB\xBF" . implode("\r\n", array_map(fn($l) => implode(';', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', $l)), $lines)) . "\r\n";
        $book = [['Rechnungsnummer', 'Datum', 'Art', 'Kunde', 'Netto', 'USt', 'Brutto', 'Zu zahlen', 'Bezahlt', 'Status']];
        foreach ($rows as $i) {
            $book[] = [$i['number'], format_date($i['invoice_date']), self::TYPES[$i['type']], $i['recipient'][0] ?? '', number_format((float)$i['net_total'], 2, ',', ''),
                number_format((float)$i['tax_total'], 2, ',', ''), number_format((float)$i['gross_total'], 2, ',', ''), number_format((float)$i['amount_due'], 2, ',', ''),
                number_format((float)$i['paid_total'], 2, ',', ''), self::STATES[$i['state']]];
        }
        $pays = [['Rechnungsnummer', 'Zahlungsdatum', 'Betrag', 'Zahlart', 'Notiz']];
        foreach (Db::all("SELECT p.*, i.number FROM invoice_payments p JOIN invoices i ON i.id = p.invoice_id WHERE p.cancelled_at IS NULL AND p.paid_on BETWEEN ? AND ? ORDER BY p.paid_on", [$from, $to]) as $p) {
            $pays[] = [$p['number'], format_date($p['paid_on']), number_format((float)$p['amount'], 2, ',', ''), self::METHODS[$p['method']] ?? $p['method'], $p['note']];
        }
        $file = tempnam(sys_get_temp_dir(), 'exp');
        $zip = new ZipArchive();
        $zip->open($file, ZipArchive::OVERWRITE);
        $zip->addFromString("Rechnungsausgangsbuch_$ym.csv", $csv($book));
        $zip->addFromString("Zahlungseingaenge_$ym.csv", $csv($pays));
        foreach ($rows as $i) if ($pdf = self::storedPdf($i)) $zip->addFromString("Rechnungen/{$i['number']}.pdf", $pdf);
        $zip->close();
        $data = (string)file_get_contents($file);
        @unlink($file);
        return $data;
    }
}
