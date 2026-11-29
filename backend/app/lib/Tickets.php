<?php
declare(strict_types=1);

final class Tickets
{
    public static function nextRef(string $prefix, string $table, int $digits): string
    {
        $yy = date('y');
        $like = "$prefix-$yy-%";
        $last = (string)Db::value("SELECT ref FROM $table WHERE ref LIKE ? ORDER BY id DESC LIMIT 1", [$like]);
        $n = $last !== '' ? (int)substr($last, strrpos($last, '-') + 1) + 1 : 1;
        return sprintf('%s-%s-%0' . $digits . 'd', $prefix, $yy, $n);
    }

    public static function refFromSubject(string $subject): ?string
    {
        return preg_match('/\[(RT-\d{2}-\d{4,})\]/', $subject, $m) ? $m[1] : null;
    }

    /**
     * Legt ein Ticket an.
     * @param array{account:string,source:string,subject?:string,topic?:string,name?:string,email?:string,phone?:string,company?:string,created_at?:string,assignee_id?:?int} $d
     */
    public static function create(array $d): array
    {
        $ts = $d['created_at'] ?? now();
        $email = mb_strtolower(trim((string)($d['email'] ?? '')));
        $customerId = $email !== '' ? int_or_null(Db::value('SELECT id FROM customers WHERE email = ? LIMIT 1', [$email])) : null;
        for ($try = 0; ; $try++) {
            try {
                $id = Db::insert('tickets', [
                    'ref'              => self::nextRef('RT', 'tickets', 4),
                    'account'          => $d['account'],
                    'source'           => $d['source'],
                    'status'           => 'new',
                    'subject'          => mb_substr(trim((string)($d['subject'] ?? '')) ?: '(ohne Betreff)', 0, 255),
                    'topic'            => mb_substr((string)($d['topic'] ?? ''), 0, 80),
                    'name'             => mb_substr(trim((string)($d['name'] ?? '')), 0, 150),
                    'email'            => mb_substr($email, 0, 190),
                    'phone'            => mb_substr(trim((string)($d['phone'] ?? '')), 0, 60),
                    'company'          => mb_substr(trim((string)($d['company'] ?? '')), 0, 150),
                    'customer_id'      => $customerId,
                    'assignee_id'      => $d['assignee_id'] ?? null,
                    'unread'           => 1,
                    'last_in_at'       => $ts,
                    'last_activity_at' => $ts,
                    'created_at'       => $ts,
                    'updated_at'       => now(),
                ]);
                break;
            } catch (PDOException $ex) {
                if ($try >= 3) throw $ex; // gleichzeitige Anlage → Nummer neu vergeben
            }
        }
        return Db::one('SELECT * FROM tickets WHERE id = ?', [$id]);
    }

    public static function addMessage(int $ticketId, array $m): int
    {
        $id = Db::insert('ticket_messages', [
            'ticket_id'  => $ticketId,
            'account'    => (string)($m['account'] ?? ''),
            'direction'  => $m['direction'],
            'user_id'    => $m['user_id'] ?? null,
            'from_name'  => mb_substr((string)($m['from_name'] ?? ''), 0, 150),
            'from_email' => mb_substr(mb_strtolower((string)($m['from_email'] ?? '')), 0, 190),
            'to_emails'  => mb_substr((string)($m['to_emails'] ?? ''), 0, 500),
            'subject'    => mb_substr((string)($m['subject'] ?? ''), 0, 255),
            'body'       => mb_substr((string)($m['body'] ?? ''), 0, 60000),
            'message_id' => mb_substr((string)($m['message_id'] ?? ''), 0, 255),
            'created_at' => $m['created_at'] ?? now(),
        ]);
        $ts = $m['created_at'] ?? now();
        if ($m['direction'] === 'in') {
            Db::run('UPDATE tickets SET unread = 1, last_in_at = ?, last_activity_at = ?, updated_at = ?, snooze_until = NULL WHERE id = ?', [$ts, max($ts, now()), now(), $ticketId]);
            // Antwort auf ein abgeschlossenes Ticket → wieder öffnen
            Db::run("UPDATE tickets SET status = 'open' WHERE id = ? AND status IN ('lost','no_need')", [$ticketId]);
        } else {
            Db::run('UPDATE tickets SET last_out_at = ?, last_activity_at = ?, updated_at = ? WHERE id = ?', [$ts, max($ts, now()), now(), $ticketId]);
        }
        return $id;
    }

    public static function event(int $ticketId, string $type, string $body = '', ?int $userId = null): void
    {
        Db::insert('ticket_events', [
            'ticket_id' => $ticketId,
            'user_id'   => $userId,
            'type'      => $type,
            'body'      => $body,
            'created_at' => now(),
        ]);
        Db::run('UPDATE tickets SET last_activity_at = ?, updated_at = ? WHERE id = ?', [now(), now(), $ticketId]);
    }

    /** Verlauf: Nachrichten + Ereignisse chronologisch */
    public static function timeline(int $ticketId): array
    {
        $items = [];
        foreach (Db::all('SELECT m.*, u.name AS user_name FROM ticket_messages m LEFT JOIN users u ON u.id = m.user_id WHERE m.ticket_id = ?', [$ticketId]) as $m) {
            $m['kind'] = 'message';
            $m['files'] = Db::all('SELECT id, name, size, mime FROM files WHERE owner_type = ? AND message_id = ?', ['ticket', $m['id']]);
            $items[] = $m;
        }
        foreach (Db::all('SELECT e.*, u.name AS user_name FROM ticket_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.ticket_id = ?', [$ticketId]) as $e) {
            $e['kind'] = 'event';
            $items[] = $e;
        }
        usort($items, fn($a, $b) => [$a['created_at'], $a['kind'] === 'event' ? 1 : 0, $a['id']] <=> [$b['created_at'], $b['kind'] === 'event' ? 1 : 0, $b['id']]);
        return $items;
    }

    /** Letzte Message-ID eines Tickets (für Threading beim Antworten) */
    public static function threadHeaders(int $ticketId): array
    {
        $ids = array_values(array_filter(array_column(
            Db::all("SELECT message_id FROM ticket_messages WHERE ticket_id = ? AND message_id <> '' AND message_id NOT LIKE '<local-%' ORDER BY created_at, id", [$ticketId]),
            'message_id'
        )));
        if (!$ids) return [];
        return ['in_reply_to' => end($ids), 'references' => implode(' ', array_slice($ids, -10))];
    }

    public static function setStatus(array $t, string $status, array $u): void
    {
        if (!isset(TICKET_STATUSES[$status]) || $t['status'] === $status) return;
        Db::update('tickets', ['status' => $status, 'updated_at' => now()], (int)$t['id']);
        self::event((int)$t['id'], 'status', TICKET_STATUSES[$t['status']] . ' → ' . TICKET_STATUSES[$status], (int)$u['id']);
        Activity::log('ticket_status', 'ticket', (int)$t['id'], $t['ref'] . ': ' . TICKET_STATUSES[$status]);
    }

    /** Platzhalter in Textbausteinen */
    public static function fillSnippet(string $body, array $t, array $u): string
    {
        $first = trim(explode(' ', trim((string)$t['name']))[0] ?? '');
        return strtr($body, [
            '{vorname}' => $first !== '' ? $first : 'zusammen',
            '{name}'    => (string)$t['name'],
            '{firma}'   => (string)$t['company'],
            '{ref}'     => (string)$t['ref'],
            '{ich}'     => (string)$u['name'],
        ]);
    }

    /** Anonymisiert abgeschlossene Tickets ohne Projekt nach X Monaten (DSGVO). */
    public static function anonymizeOld(): int
    {
        $months = max(3, (int)Settings::get('anonymize_months', '12'));
        $before = date('Y-m-d H:i:s', strtotime("-$months months"));
        $rows = Db::all("SELECT id, ref FROM tickets WHERE status IN ('lost','no_need') AND project_id IS NULL
            AND anonymized_at IS NULL AND last_activity_at < ?", [$before]);
        foreach ($rows as $r) {
            Db::run("UPDATE tickets SET name = 'Anonymisiert', email = '', phone = '', company = '', subject = '(anonymisiert)',
                customer_id = NULL, anonymized_at = ? WHERE id = ?", [now(), $r['id']]);
            Db::run("UPDATE ticket_messages SET from_name = '', from_email = '', to_emails = '', subject = '', body = '(anonymisiert)' WHERE ticket_id = ?", [$r['id']]);
            Db::run("UPDATE ticket_events SET body = '(anonymisiert)' WHERE ticket_id = ? AND type IN ('note','system')", [$r['id']]);
            Db::run("UPDATE bookings SET name = 'Anonymisiert', company = '', email = '', phone = '', address = '', message = '', cancel_reason = '', ip_hash = '' WHERE ticket_id = ?", [$r['id']]);
            Db::run("UPDATE meetings SET answers = '{}', contact = '{}', demo_what = '' WHERE ticket_id = ?", [$r['id']]);
            Db::run("DELETE FROM files WHERE owner_type = 'ticket' AND owner_id = ?", [$r['id']]);
            Activity::log('ticket_anonymize', 'ticket', (int)$r['id'], $r['ref'], null);
        }
        Db::run('DELETE FROM mail_other WHERE created_at < ?', [$before]);
        return count($rows);
    }
}
