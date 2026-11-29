<?php
declare(strict_types=1);

/**
 * Entscheidet für eine eingehende Mail: an bestehendes Ticket hängen, neues Ticket oder „Sonstiges“.
 * Reine Logik ohne IMAP – dadurch testbar.
 */
final class MailSort
{
    /**
     * @param array{subject:string,from_email:string,in_reply_to:string,references:string,headers:array<string,string>} $m
     * @return array{action:'attach'|'ticket'|'other', ticket?:array, reason:string}
     */
    public static function decide(array $m, string $account): array
    {
        // 1) Referenz im Betreff
        if ($ref = Tickets::refFromSubject($m['subject'])) {
            $t = Db::one('SELECT * FROM tickets WHERE ref = ?', [$ref]);
            if ($t) return ['action' => 'attach', 'ticket' => $t, 'reason' => 'ref'];
        }
        // 2) Threading: Antwort auf eine Mail, die wir kennen
        preg_match_all('/<[^>]+>/', $m['in_reply_to'] . ' ' . $m['references'], $ids);
        foreach (array_reverse(array_unique($ids[0])) as $id) {
            $row = Db::one('SELECT ticket_id FROM ticket_messages WHERE message_id = ? LIMIT 1', [$id]);
            if ($row) {
                $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$row['ticket_id']]);
                if ($t) return ['action' => 'attach', 'ticket' => $t, 'reason' => 'thread'];
            }
        }
        // 3) Automatische Mails (Newsletter, Systemmails, Abwesenheitsnotizen) → Sonstiges
        if ($why = self::automatedReason($m)) return ['action' => 'other', 'reason' => $why];
        // 4) Absender hat ein offenes Ticket in diesem Postfach (letzte 30 Tage)
        if ($m['from_email'] !== '') {
            $t = Db::one("SELECT * FROM tickets WHERE email = ? AND account = ? AND status IN ('new','open','meeting','offer')
                AND last_activity_at > ? ORDER BY last_activity_at DESC LIMIT 1",
                [mb_strtolower($m['from_email']), $account, date('Y-m-d H:i:s', strtotime('-30 days'))]);
            if ($t) return ['action' => 'attach', 'ticket' => $t, 'reason' => 'sender'];
        }
        return ['action' => 'ticket', 'reason' => 'new'];
    }

    public static function automatedReason(array $m): ?string
    {
        $h = array_change_key_case($m['headers'], CASE_LOWER);
        $from = mb_strtolower($m['from_email']);
        if (MailAccounts::isOwn($from)) return 'intern';
        $auto = mb_strtolower($h['auto-submitted'] ?? '');
        if ($auto !== '' && $auto !== 'no') return 'automatisch';
        if (($h['list-unsubscribe'] ?? '') !== '' || ($h['list-id'] ?? '') !== '') return 'newsletter';
        if (in_array(mb_strtolower($h['precedence'] ?? ''), ['bulk', 'list', 'junk', 'auto_reply'], true)) return 'newsletter';
        if (($h['x-autoreply'] ?? '') !== '' || ($h['x-autorespond'] ?? '') !== '') return 'abwesenheit';
        foreach (preg_split('/\R/', Settings::get('ignore_senders')) ?: [] as $rule) {
            $rule = mb_strtolower(trim($rule));
            if ($rule !== '' && str_contains($from, $rule)) return 'ignoriert';
        }
        if ($from === '') return 'ohne-absender';
        return null;
    }
}
