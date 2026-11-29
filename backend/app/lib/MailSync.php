<?php
declare(strict_types=1);

/**
 * Gleicht alle Postfächer ab: Posteingang → Tickets/Sonstiges, Gesendet → Antworten, die direkt
 * aus Outlook/Handy geschrieben wurden, landen im Ticket-Verlauf. Mails bleiben immer im Postfach.
 */
final class MailSync
{
    private const MAX_PER_RUN = 150;
    private const ATTACH_MAX = 10 * 1024 * 1024;
    private const ATTACH_TOTAL = 25 * 1024 * 1024;

    /** Höchstens alle 5 Minuten (für Seitenaufrufe) */
    public static function maybeRun(): void
    {
        if (time() - (int)Settings::get('mail_sync_at', '0') < 300) return;
        self::runAll();
    }

    public static function runAll(bool $manual = false): array
    {
        Settings::set('mail_sync_at', (string)time());
        $out = [];
        foreach (array_keys(MailAccounts::all()) as $key) {
            if (!MailAccounts::imapConfigured($key)) {
                $out[$key] = 'nicht eingerichtet';
                continue;
            }
            // Nach einer abgelehnten Anmeldung 30 Min. Pause – sonst sperrt der Mailserver den Zugang nach vielen Fehlversuchen
            if (!$manual && (int)Settings::get("mail_paused_$key", '0') > time()) {
                $out[$key] = 'pausiert (Anmeldung abgelehnt – Passwort unter „Postfächer“ prüfen)';
                continue;
            }
            try {
                $out[$key] = self::syncAccount($key);
                Settings::set("mail_error_$key", '');
            } catch (Throwable $ex) {
                $msg = MailAccounts::explain($ex->getMessage());
                if (MailAccounts::isAuthError($ex->getMessage())) Settings::set("mail_paused_$key", (string)(time() + 1800));
                Settings::set("mail_error_$key", date('d.m. H:i') . ': ' . $msg);
                error_log("[MailSync:$key] " . $ex->getMessage());
                $out[$key] = 'Fehler: ' . $msg;
            }
        }
        return $out;
    }

    public static function syncAccount(string $key): array
    {
        $imap = MailAccounts::conn($key);
        $stats = ['neu' => 0, 'angehaengt' => 0, 'sonstiges' => 0, 'gesendet' => 0];
        foreach (self::newUids($imap, $key, 'INBOX') as $uid => $m) {
            $r = self::importInbox($imap, $key, $uid, $m);
            if ($r) $stats[$r]++;
        }
        $sent = MailAccounts::folderFor($key, 'sent');
        if ($sent) {
            foreach (self::newUids($imap, $key, $sent) as $uid => $m) {
                if (self::importSent($imap, $key, $sent, $uid, $m)) $stats['gesendet']++;
            }
        }
        return $stats;
    }

    /** @return array<int, array> UID → Kopfdaten, nur neue seit dem letzten Lauf */
    private static function newUids(Imap $imap, string $key, string $folder): array
    {
        $info = $imap->select($folder, true);
        $stateKey = 'mail_state_' . $key . '_' . substr(md5($folder), 0, 8);
        $state = json_decode(Settings::get($stateKey), true) ?: [];
        $last = ((int)($state['validity'] ?? 0) === (int)$info['uidvalidity']) ? (int)($state['uid'] ?? 0) : 0;
        if ($last === 0) {
            $uids = $imap->search(['SINCE', date('d-M-Y', strtotime('-14 days'))]);
        } else {
            $uids = array_values(array_filter($imap->search(['UID', ($last + 1) . ':*']), fn($u) => $u > $last));
        }
        $uids = array_slice($uids, 0, self::MAX_PER_RUN); // Rest beim nächsten Lauf
        $out = [];
        foreach (array_chunk($uids, 50) as $chunk) {
            foreach ($imap->fetchSummaries($chunk) as $uid => $m) $out[$uid] = $m;
        }
        ksort($out);
        $max = $uids ? max($uids) : $last;
        Settings::set($stateKey, json_encode(['validity' => (int)$info['uidvalidity'], 'uid' => max($max, $last)]));
        return $out;
    }

    private static function msgId(array $m, string $key, int $uid): string
    {
        return $m['message_id'] !== '' ? $m['message_id'] : ('<local-' . $key . '-' . $uid . '-' . md5($m['subject'] . $m['date']) . '>');
    }

    private static function known(string $msgId, string $key): bool
    {
        return (bool)Db::value('SELECT COUNT(*) FROM ticket_messages WHERE message_id = ?', [$msgId])
            || (bool)Db::value('SELECT COUNT(*) FROM mail_other WHERE message_id = ? AND account = ?', [$msgId, $key]);
    }

    private static function importInbox(Imap $imap, string $key, int $uid, array $m): ?string
    {
        $msgId = self::msgId($m, $key, $uid);
        if (self::known($msgId, $key)) return null;
        if ($imap->selected !== 'INBOX') $imap->select('INBOX', true);
        $raw = $imap->fetchRaw($uid);
        if ($raw === null) return null;
        $mime = MailMime::parse($raw);
        $from = $m['from'][0] ?? ['name' => '', 'email' => ''];
        $headers = [];
        foreach (['auto-submitted', 'list-unsubscribe', 'list-id', 'precedence', 'x-autoreply', 'x-autorespond'] as $h) {
            $headers[$h] = $mime->rawHeader($h);
        }
        $parsed = [
            'subject' => (string)$m['subject'], 'from_email' => mb_strtolower((string)$from['email']),
            'in_reply_to' => (string)$m['in_reply_to'], 'references' => (string)$m['references'], 'headers' => $headers,
        ];
        $decision = MailSort::decide($parsed, $key);
        $date = $m['date'] ?? now();

        if ($decision['action'] === 'other') {
            Db::insert('mail_other', [
                'account' => $key, 'message_id' => mb_substr($msgId, 0, 255), 'uid' => $uid,
                'from_name' => mb_substr((string)$from['name'], 0, 150), 'from_email' => mb_substr((string)$from['email'], 0, 190),
                'subject' => mb_substr((string)$m['subject'], 0, 255), 'reason' => $decision['reason'],
                'received_at' => $date, 'created_at' => now(),
            ]);
            return 'sonstiges';
        }

        $isNew = $decision['action'] === 'ticket';
        $ticket = $isNew
            ? Tickets::create(['account' => $key, 'source' => 'mail', 'subject' => (string)$m['subject'],
                'name' => (string)$from['name'], 'email' => (string)$from['email'], 'created_at' => $date])
            : $decision['ticket'];

        $body = $mime->text();
        if (!$isNew) $body = MailMime::stripQuoted($body);
        $mid = Tickets::addMessage((int)$ticket['id'], [
            'account' => $key, 'direction' => 'in', 'from_name' => $from['name'], 'from_email' => $from['email'],
            'to_emails' => MailMime::formatAddresses($m['to'] ?? []), 'subject' => $m['subject'], 'body' => $body,
            'message_id' => $msgId, 'created_at' => $date,
        ]);
        self::saveAttachments($mime, (int)$ticket['id'], $mid);

        if ($isNew) {
            Tickets::event((int)$ticket['id'], 'system', 'Per E-Mail an ' . MailAccounts::label($key) . ' eingegangen');
            Notify::newTicket($ticket);
            return 'neu';
        }
        if ($ticket['account'] !== $key) {
            Tickets::event((int)$ticket['id'], 'system', 'Antwort kam über ' . MailAccounts::label($key));
        }
        Notify::reply($ticket, $body);
        return 'angehaengt';
    }

    /** Mails aus „Gesendet“, die zu einem Ticket gehören (z. B. am Handy beantwortet) */
    private static function importSent(Imap $imap, string $key, string $folder, int $uid, array $m): bool
    {
        $msgId = self::msgId($m, $key, $uid);
        if (self::known($msgId, $key)) return false;
        $ticket = null;
        if ($ref = Tickets::refFromSubject((string)$m['subject'])) {
            $ticket = Db::one('SELECT * FROM tickets WHERE ref = ?', [$ref]);
        }
        if (!$ticket) {
            preg_match_all('/<[^>]+>/', $m['in_reply_to'] . ' ' . $m['references'], $ids);
            foreach (array_reverse(array_unique($ids[0])) as $id) {
                $row = Db::one('SELECT ticket_id FROM ticket_messages WHERE message_id = ? LIMIT 1', [$id]);
                if ($row) { $ticket = Db::one('SELECT * FROM tickets WHERE id = ?', [$row['ticket_id']]); break; }
            }
        }
        if (!$ticket) return false;
        if ($imap->selected !== $folder) $imap->select($folder, true);
        $raw = $imap->fetchRaw($uid);
        if ($raw === null) return false;
        $mime = MailMime::parse($raw);
        Tickets::addMessage((int)$ticket['id'], [
            'account' => $key, 'direction' => 'out', 'from_name' => $m['from'][0]['name'] ?? '',
            'from_email' => $m['from'][0]['email'] ?? '', 'to_emails' => MailMime::formatAddresses($m['to'] ?? []),
            'subject' => $m['subject'], 'body' => MailMime::stripQuoted($mime->text()), 'message_id' => $msgId,
            'created_at' => $m['date'] ?? now(),
        ]);
        Tickets::event((int)$ticket['id'], 'system', 'Antwort außerhalb der Werkbank gesendet (aus „Gesendet“ übernommen)');
        return true;
    }

    private static function saveAttachments(MailMime $mime, int $ticketId, int $messageId): void
    {
        $total = 0;
        foreach ($mime->attachments() as $a) {
            if ($a['inline'] || $a['size'] > self::ATTACH_MAX || $total + $a['size'] > self::ATTACH_TOTAL) continue;
            $p = $mime->partData($a['index']);
            if (!$p) continue;
            $total += $a['size'];
            Files::store('ticket', $ticketId, MailMime::sanitizeFilename($a['filename']) ?: 'anhang', $a['type'], $p['data'], null, $messageId);
        }
    }

    /** Mail aus „Sonstiges“ nachträglich als Ticket übernehmen */
    public static function promote(array $row): int
    {
        $key = $row['account'];
        $imap = MailAccounts::conn($key);
        $imap->select('INBOX', true);
        $raw = $row['uid'] ? $imap->fetchRaw((int)$row['uid']) : null;
        if ($raw === null) throw new RuntimeException('Die Mail ist nicht mehr im Posteingang (verschoben oder gelöscht).');
        $mime = MailMime::parse($raw);
        $t = Tickets::create(['account' => $key, 'source' => 'mail', 'subject' => $row['subject'],
            'name' => $row['from_name'], 'email' => $row['from_email'], 'created_at' => $row['received_at']]);
        $mid = Tickets::addMessage((int)$t['id'], ['account' => $key, 'direction' => 'in', 'from_name' => $row['from_name'],
            'from_email' => $row['from_email'], 'subject' => $row['subject'], 'body' => $mime->text(),
            'message_id' => $row['message_id'], 'created_at' => $row['received_at']]);
        self::saveAttachments($mime, (int)$t['id'], $mid);
        Tickets::event((int)$t['id'], 'system', 'Aus „Sonstiges“ übernommen', (int)(Auth::user()['id'] ?? 0) ?: null);
        Db::delete('mail_other', (int)$row['id']);
        return (int)$t['id'];
    }
}
