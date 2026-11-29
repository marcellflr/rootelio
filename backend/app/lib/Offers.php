<?php
declare(strict_types=1);

/** Angebote: Entwurf → senden (PDF + Link) → online annehmen/ablehnen → Vertrag oder Rechnung. */
final class Offers
{
    public const STATUSES = ['draft' => 'Entwurf', 'sent' => 'Versendet', 'accepted' => 'Angenommen', 'declined' => 'Abgelehnt', 'expired' => 'Abgelaufen'];

    public static function find(int $id): ?array
    {
        $o = Db::one('SELECT * FROM offers WHERE id = ?', [$id]);
        return $o ? self::hydrate($o) : null;
    }

    public static function byToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
        $o = Db::one('SELECT * FROM offers WHERE token = ?', [$token]);
        return $o ? self::hydrate($o) : null;
    }

    public static function hydrate(array $o): array
    {
        $o['items'] = json_decode((string)$o['items'], true) ?: [];
        $o['recipient'] = json_decode((string)($o['recipient'] ?? ''), true) ?: [];
        if ($o['status'] === 'sent' && $o['valid_until'] && $o['valid_until'] < date('Y-m-d')) $o['status'] = 'expired';
        return $o;
    }

    /** Neues Angebot – aus Projekt (und/oder Ticket) */
    public static function create(?array $project, ?array $ticket, array $u): int
    {
        $customerId = $project['customer_id'] ?? null;
        if (!$customerId && $ticket) $customerId = Customers::fromTicket($ticket);
        $title = $project['title'] ?? ($ticket['subject'] ?? 'Angebot');
        $days = max(7, (int)Settings::get('offer_valid_days', '30'));
        $id = Db::insert('offers', [
            'ref' => Tickets::nextRef('AN', 'offers', 3), 'project_id' => $project['id'] ?? null, 'ticket_id' => $ticket['id'] ?? ($project['ticket_id'] ?? null),
            'customer_id' => $customerId, 'status' => 'draft', 'title' => mb_substr((string)$title, 0, 190),
            'intro' => Settings::get('offer_intro', "vielen Dank für das gute Gespräch. Wie besprochen erhältst du hier mein Angebot:"),
            'items' => json_encode([['title' => '', 'text' => '', 'qty' => 1, 'unit' => 'pauschal', 'price' => 0]]),
            'terms' => Settings::get('offer_terms', "Das Angebot gilt bis zum angegebenen Datum. Mit der Annahme beauftragst du die genannten Leistungen; Einzelheiten regelt der Vertrag."),
            'valid_until' => date('Y-m-d', strtotime("+$days days")), 'tax_mode' => Docs::taxMode(),
            'token' => bin2hex(random_bytes(16)), 'net_total' => 0, 'tax_total' => 0, 'gross_total' => 0,
            'created_by' => (int)$u['id'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        Activity::log('offer', 'project', $project['id'] ?? null, 'Angebot angelegt');
        return $id;
    }

    public static function save(int $id, array $in): void
    {
        $o = self::find($id);
        if (!$o || $o['status'] !== 'draft') throw new RuntimeException('Nur Entwürfe lassen sich bearbeiten.');
        $items = Docs::itemsFromPost((array)($in['items'] ?? []));
        $tax = in_array($in['tax_mode'] ?? '', ['small', '19', '7'], true) ? $in['tax_mode'] : $o['tax_mode'];
        Db::update('offers', [
            'title' => mb_substr(trim((string)($in['title'] ?? '')), 0, 190) ?: $o['title'],
            'intro' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['intro'] ?? ''))), 0, 3000),
            'terms' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['terms'] ?? ''))), 0, 3000),
            'valid_until' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['valid_until'] ?? '')) ? $in['valid_until'] : $o['valid_until'],
            'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'tax_mode' => $tax, 'updated_at' => now(),
        ] + Docs::totals($items, $tax), $id);
    }

    public static function missing(array $o): array
    {
        $m = [];
        $c = $o['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]) : null;
        if (!$c) $m[] = 'Kein Kunde zugeordnet';
        elseif (!filter_var($c['email'], FILTER_VALIDATE_EMAIL)) $m[] = 'Kunde hat keine gültige E-Mail-Adresse';
        if (!array_filter($o['items'], fn($i) => $i['title'] !== '')) $m[] = 'Keine Positionen';
        if ((float)$o['gross_total'] <= 0) $m[] = 'Angebotsbetrag ist 0 €';
        return $m;
    }

    public static function recipientLines(?array $c): array
    {
        if (!$c) return [];
        return array_values(array_filter(array_merge([$c['company'] ?: $c['name'], $c['company'] ? $c['name'] : ''], preg_split('/\R/', (string)$c['address']) ?: []), fn($x) => trim((string)$x) !== ''));
    }

    public static function publicUrl(array $o): string
    {
        return abs_url('angebot/' . $o['token']);
    }

    public static function pdf(array $o): string
    {
        $c = $o['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]) : null;
        $first = $c ? explode(' ', trim((string)($c['name'] ?: '')))[0] : '';
        return Docs::pdf([
            'title' => 'Angebot', 'number' => $o['ref'],
            'rows' => array_filter([['Angebotsnummer', $o['ref']], ['Datum', format_date($o['sent_at'] ?: date('Y-m-d'))],
                ['Gültig bis', format_date($o['valid_until'])], $c ? ['Kundennummer', $c['ref']] : null]),
            'recipient' => $o['recipient'] ?: self::recipientLines($c),
            'intro' => ($first !== '' ? "Hallo $first,\n\n" : '') . $o['intro'],
            'items' => $o['items'], 'tax_mode' => $o['tax_mode'],
            'totals' => ['net_total' => (float)$o['net_total'], 'tax_total' => (float)$o['tax_total'], 'gross_total' => (float)$o['gross_total']],
            'deductions' => [], 'amount_due' => (float)$o['gross_total'],
            'terms' => $o['terms'] . "\n\nOnline ansehen und annehmen: " . self::publicUrl($o),
            'issuer' => Docs::company(),
        ]);
    }

    /** Versenden: PDF + Link per Mail, Kopie im Ticket-Verlauf */
    public static function send(int $id, array $u, string $account, string $body): void
    {
        $o = self::find($id);
        if (!$o || !in_array($o['status'], ['draft', 'sent', 'expired'], true)) throw new RuntimeException('Dieses Angebot kann nicht (mehr) gesendet werden.');
        if ($m = self::missing($o)) throw new RuntimeException('Noch nicht vollständig: ' . implode(' · ', $m) . '.');
        $c = Db::one('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]);
        Db::update('offers', ['status' => 'sent', 'sent_at' => $o['sent_at'] ?: now(), 'recipient' => json_encode(self::recipientLines($c), JSON_UNESCAPED_UNICODE), 'updated_at' => now()], $id);
        $o = self::find($id);
        $pdf = self::pdf($o);
        $subject = "Angebot {$o['ref']}: {$o['title']}";
        $thread = $o['ticket_id'] ? Tickets::threadHeaders((int)$o['ticket_id']) : [];
        if ($o['ticket_id']) $subject .= ' [' . Db::value('SELECT ref FROM tickets WHERE id = ?', [$o['ticket_id']]) . ']';
        $ok = Mailer::send($account, $c['email'], $subject, $body, $thread + ['attachments' => [['name' => "Angebot {$o['ref']}.pdf", 'type' => 'application/pdf', 'data' => $pdf]]]);
        if (!$ok) throw new RuntimeException('Senden fehlgeschlagen: ' . Mailer::$lastError);
        if ($o['ticket_id']) {
            $acc = MailAccounts::get($account);
            Tickets::addMessage((int)$o['ticket_id'], ['account' => $account, 'direction' => 'out', 'user_id' => $u['id'], 'from_name' => $acc['name'] ?? '',
                'from_email' => $acc['address'] ?? '', 'to_emails' => $c['email'], 'subject' => $subject, 'body' => $body . "\n\n[Anhang: Angebot {$o['ref']}.pdf]", 'message_id' => Mailer::$lastMessageId]);
            $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$o['ticket_id']]);
            if ($t && in_array($t['status'], ['new', 'open', 'meeting'], true)) Tickets::setStatus($t, 'offer', $u);
        }
        if ($o['project_id']) Files::store('project', (int)$o['project_id'], "Angebot {$o['ref']}.pdf", 'application/pdf', $pdf, (int)$u['id']);
        Activity::log('offer', 'project', $o['project_id'] ? (int)$o['project_id'] : null, $o['ref'] . ' gesendet an ' . $c['email']);
    }

    public static function accept(array $o, string $name): void
    {
        if ($o['status'] !== 'sent') throw new RuntimeException('Dieses Angebot kann nicht mehr angenommen werden.');
        Db::update('offers', ['status' => 'accepted', 'accepted_at' => now(), 'accepted_name' => mb_substr($name, 0, 150),
            'accepted_ip' => client_ip_hash(), 'updated_at' => now()], (int)$o['id']);
        if ($o['ticket_id']) {
            Tickets::event((int)$o['ticket_id'], 'system', "Angebot {$o['ref']} online angenommen von $name");
            $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$o['ticket_id']]);
            if ($t && $t['status'] !== 'won') Db::update('tickets', ['status' => 'won', 'unread' => 1, 'updated_at' => now()], (int)$t['id']);
        }
        Activity::log('offer', 'project', $o['project_id'] ? (int)$o['project_id'] : null, $o['ref'] . " angenommen von $name", null);
        self::notify($o, "✅ Angebot {$o['ref']} angenommen", "$name hat das Angebot „{$o['title']}“ über " . Docs::money((float)$o['gross_total']) . " angenommen.\n\n" . abs_url('angebote/' . $o['id']));
    }

    public static function decline(array $o, string $reason): void
    {
        if ($o['status'] !== 'sent') throw new RuntimeException('Dieses Angebot kann nicht mehr abgelehnt werden.');
        Db::update('offers', ['status' => 'declined', 'declined_at' => now(), 'decline_reason' => mb_substr($reason, 0, 1000), 'updated_at' => now()], (int)$o['id']);
        if ($o['ticket_id']) Tickets::event((int)$o['ticket_id'], 'system', "Angebot {$o['ref']} online abgelehnt" . ($reason !== '' ? ": $reason" : ''));
        self::notify($o, "Angebot {$o['ref']} abgelehnt", "Das Angebot „{$o['title']}“ wurde abgelehnt." . ($reason !== '' ? "\n\nBegründung: $reason" : '') . "\n\n" . abs_url('angebote/' . $o['id']));
    }

    private static function notify(array $o, string $subject, string $text): void
    {
        $to = [];
        if ($o['created_by']) $to[] = (string)Db::value('SELECT email FROM users WHERE id = ?', [$o['created_by']]);
        foreach (Db::all("SELECT email FROM users WHERE role = 'owner' AND active = 1") as $r) $to[] = $r['email'];
        $to = array_values(array_unique(array_filter($to, fn($a) => $a && !MailAccounts::isOwn($a))));
        if ($to) Mailer::send(MailAccounts::systemKey(), $to, $subject, $text, ['save_sent' => false, 'auto' => true, 'from_name' => 'ROOTELIO Werkbank']);
    }
}
