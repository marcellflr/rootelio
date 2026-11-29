<?php
declare(strict_types=1);

/** Legt alle Tabellen an (idempotent). Neue Spalten später über upgrade(). */
final class Schema
{
    public const VERSION = 3;

    public static function migrate(): void
    {
        $mysql = Db::driver() === 'mysql';
        $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $fk = $mysql ? 'INT UNSIGNED' : 'INTEGER';
        $blob = $mysql ? 'LONGBLOB' : 'BLOB';
        $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $tables = [
            "users (
                id $id,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'support',
                mailboxes VARCHAR(255) NOT NULL DEFAULT '',
                totp_secret VARCHAR(255) NOT NULL DEFAULT '',
                totp_enabled TINYINT NOT NULL DEFAULT 0,
                totp_last_step INT NOT NULL DEFAULT 0,
                active TINYINT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                last_login_at DATETIME NULL
            )",
            "settings (
                name VARCHAR(80) NOT NULL PRIMARY KEY,
                value TEXT
            )",
            "rate_limits (
                id $id,
                bucket VARCHAR(40) NOT NULL,
                ip_hash VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL
            )",
            "customers (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                name VARCHAR(150) NOT NULL DEFAULT '',
                company VARCHAR(150) NOT NULL DEFAULT '',
                email VARCHAR(190) NOT NULL DEFAULT '',
                phone VARCHAR(60) NOT NULL DEFAULT '',
                address TEXT,
                website VARCHAR(190) NOT NULL DEFAULT '',
                notes TEXT,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "tickets (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                account VARCHAR(40) NOT NULL,
                source VARCHAR(20) NOT NULL DEFAULT 'mail',
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                subject VARCHAR(255) NOT NULL DEFAULT '',
                topic VARCHAR(80) NOT NULL DEFAULT '',
                name VARCHAR(150) NOT NULL DEFAULT '',
                email VARCHAR(190) NOT NULL DEFAULT '',
                phone VARCHAR(60) NOT NULL DEFAULT '',
                company VARCHAR(150) NOT NULL DEFAULT '',
                customer_id $fk NULL,
                assignee_id $fk NULL,
                project_id $fk NULL,
                snooze_until DATE NULL,
                unread TINYINT NOT NULL DEFAULT 1,
                last_in_at DATETIME NULL,
                last_out_at DATETIME NULL,
                last_activity_at DATETIME NOT NULL,
                anonymized_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "ticket_messages (
                id $id,
                ticket_id $fk NOT NULL,
                account VARCHAR(40) NOT NULL DEFAULT '',
                direction VARCHAR(4) NOT NULL,
                user_id $fk NULL,
                from_name VARCHAR(150) NOT NULL DEFAULT '',
                from_email VARCHAR(190) NOT NULL DEFAULT '',
                to_emails VARCHAR(500) NOT NULL DEFAULT '',
                subject VARCHAR(255) NOT NULL DEFAULT '',
                body MEDIUMTEXT,
                message_id VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
            )",
            "ticket_events (
                id $id,
                ticket_id $fk NOT NULL,
                user_id $fk NULL,
                type VARCHAR(20) NOT NULL,
                body TEXT,
                created_at DATETIME NOT NULL,
                FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
            )",
            "mail_other (
                id $id,
                account VARCHAR(40) NOT NULL,
                message_id VARCHAR(255) NOT NULL,
                uid INT NOT NULL DEFAULT 0,
                from_name VARCHAR(150) NOT NULL DEFAULT '',
                from_email VARCHAR(190) NOT NULL DEFAULT '',
                subject VARCHAR(255) NOT NULL DEFAULT '',
                reason VARCHAR(40) NOT NULL DEFAULT '',
                received_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL
            )",
            "projects (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                customer_id $fk NULL,
                ticket_id $fk NULL,
                phase VARCHAR(20) NOT NULL DEFAULT 'understand',
                owner_id $fk NULL,
                summary TEXT,
                start_date DATE NULL,
                due_date DATE NULL,
                live_url VARCHAR(255) NOT NULL DEFAULT '',
                repo_url VARCHAR(255) NOT NULL DEFAULT '',
                vault_ref VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "project_members (
                id $id,
                project_id $fk NOT NULL,
                user_id $fk NOT NULL,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            )",
            "project_notes (
                id $id,
                project_id $fk NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'general',
                title VARCHAR(190) NOT NULL DEFAULT '',
                body MEDIUMTEXT,
                user_id $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            )",
            "project_tasks (
                id $id,
                project_id $fk NOT NULL,
                title VARCHAR(255) NOT NULL,
                done TINYINT NOT NULL DEFAULT 0,
                assignee_id $fk NULL,
                due_date DATE NULL,
                created_at DATETIME NOT NULL,
                done_at DATETIME NULL,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            )",
            "files (
                id $id,
                owner_type VARCHAR(20) NOT NULL,
                owner_id $fk NOT NULL,
                message_id $fk NULL,
                name VARCHAR(255) NOT NULL,
                mime VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
                size INT NOT NULL DEFAULT 0,
                data $blob,
                user_id $fk NULL,
                created_at DATETIME NOT NULL
            )",
            "snippets (
                id $id,
                title VARCHAR(150) NOT NULL,
                body TEXT NOT NULL,
                sort INT NOT NULL DEFAULT 0
            )",
            "cms_pages (
                page VARCHAR(60) NOT NULL PRIMARY KEY,
                data MEDIUMTEXT,
                updated_at DATETIME NOT NULL,
                updated_by $fk NULL
            )",
            "cms_media (
                id $id,
                file VARCHAR(190) NOT NULL,
                width INT NOT NULL DEFAULT 0,
                height INT NOT NULL DEFAULT 0,
                size INT NOT NULL DEFAULT 0,
                user_id $fk NULL,
                created_at DATETIME NOT NULL
            )",
            "contract_clauses (
                id $id,
                ckey VARCHAR(40) NOT NULL UNIQUE,
                title VARCHAR(150) NOT NULL,
                types VARCHAR(40) NOT NULL DEFAULT 'project,care,combo',
                default_on TINYINT NOT NULL DEFAULT 1,
                body MEDIUMTEXT,
                sort INT NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL
            )",
            "contracts (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                project_id $fk NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'project',
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                data MEDIUMTEXT,
                snapshot MEDIUMTEXT,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                finalized_at DATETIME NULL,
                signed_at DATETIME NULL
            )",
            "activity (
                id $id,
                user_id $fk NULL,
                action VARCHAR(40) NOT NULL,
                entity VARCHAR(20) NOT NULL DEFAULT '',
                entity_id $fk NULL,
                details VARCHAR(500) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL
            )",
        ];
        foreach ($tables as $t) {
            if (!$mysql) $t = str_replace('MEDIUMTEXT', 'TEXT', $t);
            Db::pdo()->exec('CREATE TABLE IF NOT EXISTS ' . $t . $suffix);
        }
        $indexes = [
            'idx_rl ON rate_limits (bucket, ip_hash, created_at)',
            'idx_t_status ON tickets (status, last_activity_at)',
            'idx_t_email ON tickets (email)',
            'idx_tm_msgid ON ticket_messages (message_id)',
            'idx_tm_ticket ON ticket_messages (ticket_id, created_at)',
            'idx_te_ticket ON ticket_events (ticket_id, created_at)',
            'idx_mo_msgid ON mail_other (account, message_id)',
            'idx_files_owner ON files (owner_type, owner_id)',
            'idx_c_email ON customers (email)',
            'idx_pm ON project_members (project_id, user_id)',
        ];
        foreach ($indexes as $ix) {
            try { Db::pdo()->exec('CREATE INDEX ' . $ix); } catch (PDOException) { /* existiert schon */ }
        }
        if ((int)Db::value('SELECT COUNT(*) FROM snippets') === 0) {
            foreach (self::defaultSnippets() as $i => [$title, $body]) {
                Db::insert('snippets', ['title' => $title, 'body' => $body, 'sort' => $i]);
            }
        }
        Contracts::seedClauses();
        Settings::set('schema_version', (string)self::VERSION);
    }

    public static function upgradeIfNeeded(): void
    {
        try {
            $v = (int)Settings::get('schema_version', '0');
        } catch (PDOException) {
            return; // noch kein Setup
        }
        if ($v > 0 && $v < self::VERSION) self::migrate();
    }

    private static function defaultSnippets(): array
    {
        return [
            ['Erstgespräch vorschlagen', "Hallo {vorname},\n\ndanke für deine Nachricht! Lass uns kurz sprechen, damit ich verstehe, wie es bei dir aktuell läuft – etwa 30 Minuten, kostenlos und unverbindlich.\n\nPasst dir einer dieser Termine?\n\n– \n– \n– \n\nGerne auch per Telefon, Video oder vor Ort.\n\nViele Grüße\n{ich}"],
            ['Rückfrage', "Hallo {vorname},\n\ndanke für deine Anfrage. Damit ich dir eine gute Einschätzung geben kann, noch eine kurze Frage:\n\n\n\nViele Grüße\n{ich}"],
            ['Kein Fit – ehrlich absagen', "Hallo {vorname},\n\ndanke, dass du an mich gedacht hast. Ehrlich gesagt bin ich für dieses Vorhaben nicht der Richtige – ich möchte dir nichts anbieten, was nicht wirklich passt.\n\n\n\nViele Grüße\n{ich}"],
        ];
    }
}
