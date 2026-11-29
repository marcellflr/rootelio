<?php
declare(strict_types=1);

final class Projects
{
    /** Ticket → Projekt: übernimmt Kunde, Titel, Erstgespräch-Vorlage und Ticket-Notizen */
    public static function fromTicket(array $t, array $u): int
    {
        $customerId = Customers::fromTicket($t);
        $title = trim((string)($t['company'] ?: $t['name'])) ?: 'Neues Projekt';
        $subject = trim(preg_replace('/^(re|aw|fwd?|wg):\s*/i', '', (string)$t['subject']) ?? '');
        if ($subject !== '' && !in_array(mb_strtolower($subject), ['anfrage über rootelio.de', '(ohne betreff)', 'anruf'], true)) {
            $title .= ' – ' . $subject;
        }
        $pid = self::create([
            'title' => mb_substr($title, 0, 190), 'customer_id' => $customerId, 'ticket_id' => (int)$t['id'],
            'owner_id' => (int)($t['assignee_id'] ?: $u['id']),
        ], $u);
        Db::update('tickets', ['project_id' => $pid, 'updated_at' => now()], (int)$t['id']);
        Tickets::event((int)$t['id'], 'system', 'Projekt angelegt: ' . Db::value('SELECT ref FROM projects WHERE id = ?', [$pid]), (int)$u['id']);
        // Notizen aus dem Ticket mitnehmen
        $notes = Db::all("SELECT body, created_at FROM ticket_events WHERE ticket_id = ? AND type = 'note' ORDER BY id", [$t['id']]);
        if ($notes) {
            $text = implode("\n\n", array_map(fn($n) => format_date($n['created_at'], 'd.m.Y') . ":\n" . $n['body'], $notes));
            self::addNote($pid, 'general', 'Notizen aus der Anfrage', $text, $u);
        }
        return $pid;
    }

    public static function create(array $d, array $u): int
    {
        for ($try = 0; ; $try++) {
            try {
                $pid = Db::insert('projects', [
                    'ref' => Tickets::nextRef('P', 'projects', 3), 'title' => $d['title'],
                    'customer_id' => $d['customer_id'] ?? null, 'ticket_id' => $d['ticket_id'] ?? null,
                    'phase' => 'understand', 'owner_id' => $d['owner_id'] ?? (int)$u['id'], 'summary' => '',
                    'start_date' => date('Y-m-d'), 'created_at' => now(), 'updated_at' => now(),
                ]);
                break;
            } catch (PDOException $ex) {
                if ($try >= 3) throw $ex;
            }
        }
        self::addNote($pid, 'meeting', 'Erstgespräch', MEETING_TEMPLATE, $u);
        Activity::log('project_create', 'project', $pid, $d['title']);
        return $pid;
    }

    public static function addNote(int $pid, string $type, string $title, string $body, array $u): int
    {
        $id = Db::insert('project_notes', [
            'project_id' => $pid, 'type' => isset(NOTE_TYPES[$type]) ? $type : 'general', 'title' => mb_substr($title, 0, 190),
            'body' => $body, 'user_id' => $u['id'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        self::touch($pid);
        return $id;
    }

    public static function touch(int $pid): void
    {
        Db::run('UPDATE projects SET updated_at = ? WHERE id = ?', [now(), $pid]);
    }
}
