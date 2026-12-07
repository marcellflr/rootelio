<?php
declare(strict_types=1);

/**
 * Rechte. Drei Rollen, bewusst einfach:
 *  - owner   (Inhaber):        alles, inkl. Team, Einstellungen, Backups, Protokoll
 *  - staff   (Mitarbeiter):    Tickets der freigegebenen Postfächer + ihm zugewiesene, alle Projekte, Kunden
 *  - support (Unterstützung):  nur ihm zugewiesene Tickets und Projekte, in denen er Mitglied ist
 * Antworten per Mail darf man nur aus Postfächern, die für einen freigegeben sind.
 */
final class Perm
{
    public const ROLES = [
        'owner'   => 'Inhaber',
        'staff'   => 'Mitarbeiter',
        'support' => 'Unterstützung',
    ];

    public const ROLE_HINTS = [
        'owner'   => 'Sieht und darf alles – auch Team, Einstellungen, Backups und das Protokoll.',
        'staff'   => 'Bearbeitet Tickets der freigegebenen Postfächer, alle Projekte und Kunden. Keine Team- und Systemeinstellungen.',
        'support' => 'Sieht nur Tickets, die ihm zugewiesen sind, und Projekte, in denen er Mitglied ist.',
    ];

    private const MATRIX = [
        'customers.view'   => ['owner', 'staff'],
        'customers.edit'   => ['owner', 'staff'],
        'projects.create'  => ['owner', 'staff'],
        'projects.all'     => ['owner', 'staff'],
        'tickets.assign'   => ['owner', 'staff'],
        'tickets.create'   => ['owner', 'staff'],
        'mail_other.view'  => ['owner', 'staff'],
        'snippets.manage'  => ['owner'],
        'team.manage'      => ['owner'],
        'settings.manage'  => ['owner'],
        'backups.manage'   => ['owner'],
        'activity.view'    => ['owner'],
        'updates.manage'   => ['owner'],
        'website.manage'   => ['owner', 'staff'],
        'contracts.manage' => ['owner', 'staff'],
        'clauses.manage'   => ['owner'],
        'offers.manage'    => ['owner', 'staff'],
        'invoices.manage'  => ['owner'],
        'finance.settings' => ['owner'],
        'time.track'       => ['owner', 'staff', 'support'],
        'time.all'         => ['owner'],
        'bookings.manage'  => ['owner'],
        'leads.manage'     => ['owner', 'staff'],
        'care.manage'      => ['owner', 'staff'],
        'delete'           => ['owner'],
    ];

    public static function can(array $u, string $perm): bool
    {
        if ($u['role'] === 'owner') return true;
        return in_array($u['role'], self::MATRIX[$perm] ?? [], true);
    }

    public static function require(array $u, string $perm): void
    {
        if (!self::can($u, $perm)) abort(403, 'Dafür fehlen dir die Rechte.');
    }

    /** Postfächer, auf die der Nutzer Zugriff hat */
    public static function mailboxes(array $u): array
    {
        $all = array_keys(MailAccounts::all());
        if ($u['role'] === 'owner') return $all;
        $mine = array_filter(array_map('trim', explode(',', (string)$u['mailboxes'])));
        return array_values(array_intersect($all, $mine));
    }

    /** WHERE-Bedingung für sichtbare Tickets (Alias t) */
    public static function ticketScope(array $u): array
    {
        if ($u['role'] === 'owner') return ['1=1', []];
        if ($u['role'] === 'staff') {
            $boxes = self::mailboxes($u);
            if (!$boxes) return ['t.assignee_id = ?', [(int)$u['id']]];
            $in = implode(',', array_fill(0, count($boxes), '?'));
            return ["(t.account IN ($in) OR t.assignee_id = ?)", [...$boxes, (int)$u['id']]];
        }
        return ['t.assignee_id = ?', [(int)$u['id']]];
    }

    public static function canSeeTicket(array $u, array $t): bool
    {
        if ($u['role'] === 'owner') return true;
        if ((int)$t['assignee_id'] === (int)$u['id']) return true;
        return $u['role'] === 'staff' && in_array($t['account'], self::mailboxes($u), true);
    }

    /** WHERE-Bedingung für sichtbare Projekte (Alias p) */
    public static function projectScope(array $u): array
    {
        if (self::can($u, 'projects.all')) return ['1=1', []];
        return ['(p.owner_id = ? OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = ?))', [(int)$u['id'], (int)$u['id']]];
    }

    public static function canSeeProject(array $u, array $p): bool
    {
        if (self::can($u, 'projects.all')) return true;
        if ((int)$p['owner_id'] === (int)$u['id']) return true;
        return (bool)Db::value('SELECT COUNT(*) FROM project_members WHERE project_id = ? AND user_id = ?', [$p['id'], $u['id']]);
    }

    /** Aus welchen Postfächern darf der Nutzer schreiben? */
    public static function sendableAccounts(array $u): array
    {
        return self::mailboxes($u);
    }
}
