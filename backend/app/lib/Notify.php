<?php
declare(strict_types=1);

/** Benachrichtigungen per Mail an das Team (über das System-Postfach). Telegram kann später dazu. */
final class Notify
{
    public static function newTicket(array $t): void
    {
        if (Settings::get('notify_new_ticket') !== '1') return;
        $to = self::recipientsFor($t);
        if (!$to) return;
        $from = trim($t['name'] . ($t['company'] ? ' (' . $t['company'] . ')' : ''));
        $via = TICKET_SOURCES[$t['source']] ?? $t['source'];
        self::send($to, "[{$t['ref']}] Neue Anfrage: " . ($from ?: $t['email']),
            "Neue Anfrage über $via (" . MailAccounts::label($t['account']) . ")\n\n"
            . "Von: $from <{$t['email']}>\nBetreff: {$t['subject']}\n\n"
            . "In der Werkbank öffnen:\n" . abs_url('tickets/' . $t['id']) . "\n");
    }

    public static function reply(array $t, string $body): void
    {
        if (Settings::get('notify_reply') !== '1') return;
        $to = self::recipientsFor($t);
        if (!$to) return;
        self::send($to, "[{$t['ref']}] Neue Antwort von " . ($t['name'] ?: $t['email']),
            mb_substr(trim($body), 0, 600) . "\n\n…\n\nIn der Werkbank öffnen:\n" . abs_url('tickets/' . $t['id']) . "\n");
    }

    /** Hinweis an alle aktiven Inhaber und Mitarbeiter (z. B. Betreuungs-Monitor) */
    public static function team(string $subject, string $text): void
    {
        self::send(array_column(Db::all("SELECT email FROM users WHERE active = 1 AND role IN ('owner','staff')"), 'email'), $subject, $text);
    }

    /** Zugewiesene Person – sonst alle Inhaber und Mitarbeiter mit Zugriff auf das Postfach */
    private static function recipientsFor(array $t): array
    {
        if (!empty($t['assignee_id'])) {
            $u = Db::one('SELECT email FROM users WHERE id = ? AND active = 1', [$t['assignee_id']]);
            if ($u) return [$u['email']];
        }
        $out = [];
        foreach (Db::all("SELECT * FROM users WHERE active = 1 AND role IN ('owner','staff')") as $u) {
            if (in_array($t['account'], Perm::mailboxes($u), true)) $out[] = $u['email'];
        }
        return $out;
    }

    private static function send(array $to, string $subject, string $text): void
    {
        // Benachrichtigungen nicht an Postfächer schicken, die selbst abgeglichen werden (sonst Schleife)
        $to = array_values(array_filter($to, fn($a) => !MailAccounts::isOwn($a)));
        if (!$to) return;
        if (!Mailer::send(MailAccounts::systemKey(), $to, $subject, $text, ['save_sent' => false, 'auto' => true, 'from_name' => 'ROOTELIO Werkbank'])) {
            error_log('[Notify] ' . Mailer::$lastError);
        }
    }
}
