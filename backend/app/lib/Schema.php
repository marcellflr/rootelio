<?php
declare(strict_types=1);

/** Legt alle Tabellen an (idempotent). Neue Spalten später über upgrade(). */
final class Schema
{
    public const VERSION = 10;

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
            "offers (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                project_id $fk NULL,
                ticket_id $fk NULL,
                customer_id $fk NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                title VARCHAR(190) NOT NULL DEFAULT '',
                intro TEXT,
                items MEDIUMTEXT,
                terms TEXT,
                valid_until DATE NULL,
                tax_mode VARCHAR(10) NOT NULL DEFAULT 'small',
                token VARCHAR(32) NOT NULL UNIQUE,
                net_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                tax_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                gross_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                recipient TEXT,
                sent_at DATETIME NULL,
                accepted_at DATETIME NULL,
                accepted_name VARCHAR(150) NOT NULL DEFAULT '',
                accepted_ip VARCHAR(64) NOT NULL DEFAULT '',
                declined_at DATETIME NULL,
                decline_reason TEXT,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "invoices (
                id $id,
                number VARCHAR(40) NULL UNIQUE,
                type VARCHAR(20) NOT NULL DEFAULT 'invoice',
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                customer_id $fk NULL,
                project_id $fk NULL,
                contract_id $fk NULL,
                offer_id $fk NULL,
                ref_invoice_id $fk NULL,
                title VARCHAR(190) NOT NULL DEFAULT '',
                intro TEXT,
                items MEDIUMTEXT,
                deductions TEXT,
                terms TEXT,
                tax_mode VARCHAR(10) NOT NULL DEFAULT 'small',
                service_date VARCHAR(100) NOT NULL DEFAULT '',
                invoice_date DATE NULL,
                due_date DATE NULL,
                net_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                tax_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                gross_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                amount_due DECIMAL(12,2) NOT NULL DEFAULT 0,
                paid_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                paid_at DATE NULL,
                recipient TEXT,
                recipient_email VARCHAR(190) NOT NULL DEFAULT '',
                issuer TEXT,
                file_id $fk NULL,
                pdf_sha256 VARCHAR(64) NOT NULL DEFAULT '',
                sent_at DATETIME NULL,
                reminder_level INT NOT NULL DEFAULT 0,
                reminded_at DATETIME NULL,
                reminders_off TINYINT NOT NULL DEFAULT 0,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                finalized_at DATETIME NULL
            )",
            "invoice_payments (
                id $id,
                invoice_id $fk NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                method VARCHAR(20) NOT NULL DEFAULT 'transfer',
                paid_on DATE NOT NULL,
                note VARCHAR(300) NOT NULL DEFAULT '',
                user_id $fk NULL,
                created_at DATETIME NOT NULL,
                cancelled_at DATETIME NULL
            )",
            "invoice_log (
                id $id,
                invoice_id $fk NOT NULL,
                action VARCHAR(40) NOT NULL,
                detail VARCHAR(500) NOT NULL DEFAULT '',
                user_id $fk NULL,
                created_at DATETIME NOT NULL
            )",
            "time_entries (
                id $id,
                project_id $fk NOT NULL,
                user_id $fk NOT NULL,
                started_at DATETIME NOT NULL,
                ended_at DATETIME NULL,
                minutes INT NOT NULL DEFAULT 0,
                note VARCHAR(300) NOT NULL DEFAULT '',
                free TINYINT NOT NULL DEFAULT 0,
                invoice_id $fk NULL,
                created_at DATETIME NOT NULL
            )",
            "meetings (
                id $id,
                ticket_id $fk NULL,
                project_id $fk NULL,
                customer_id $fk NULL,
                user_id $fk NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                form VARCHAR(20) NOT NULL DEFAULT 'phone',
                guide TEXT,
                answers MEDIUMTEXT,
                contact TEXT,
                next_step VARCHAR(20) NOT NULL DEFAULT '',
                demo_what TEXT,
                followup_date DATE NULL,
                started_at DATETIME NULL,
                finished_at DATETIME NULL,
                minutes INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "booking_slots (
                id $id,
                starts_at DATETIME NOT NULL,
                minutes INT NOT NULL DEFAULT 30,
                status VARCHAR(20) NOT NULL DEFAULT 'free',
                booking_id $fk NULL,
                created_at DATETIME NOT NULL
            )",
            "bookings (
                id $id,
                slot_id $fk NULL,
                token VARCHAR(32) NOT NULL UNIQUE,
                status VARCHAR(20) NOT NULL DEFAULT 'booked',
                starts_at DATETIME NOT NULL,
                minutes INT NOT NULL DEFAULT 30,
                name VARCHAR(150) NOT NULL DEFAULT '',
                company VARCHAR(150) NOT NULL DEFAULT '',
                email VARCHAR(190) NOT NULL DEFAULT '',
                phone VARCHAR(60) NOT NULL DEFAULT '',
                form VARCHAR(20) NOT NULL DEFAULT 'phone',
                address VARCHAR(300) NOT NULL DEFAULT '',
                message TEXT,
                ticket_id $fk NULL,
                ip_hash VARCHAR(64) NOT NULL DEFAULT '',
                video_url VARCHAR(255) NOT NULL DEFAULT '',
                reminded_at DATETIME NULL,
                cancelled_at DATETIME NULL,
                cancelled_by VARCHAR(20) NOT NULL DEFAULT '',
                cancel_reason TEXT,
                created_at DATETIME NOT NULL
            )",
            "leads (
                id $id,
                ref VARCHAR(20) NOT NULL UNIQUE,
                stage VARCHAR(20) NOT NULL DEFAULT 'idea',
                company VARCHAR(150) NOT NULL DEFAULT '',
                contact_name VARCHAR(150) NOT NULL DEFAULT '',
                salutation VARCHAR(10) NOT NULL DEFAULT '',
                trade VARCHAR(80) NOT NULL DEFAULT '',
                city VARCHAR(80) NOT NULL DEFAULT '',
                website VARCHAR(190) NOT NULL DEFAULT '',
                email VARCHAR(190) NOT NULL DEFAULT '',
                phone VARCHAR(60) NOT NULL DEFAULT '',
                reason TEXT,
                notes TEXT,
                check_json MEDIUMTEXT,
                checked_at DATETIME NULL,
                findings_selected VARCHAR(500) NOT NULL DEFAULT '',
                demo_url VARCHAR(255) NOT NULL DEFAULT '',
                demo_online_at DATETIME NULL,
                demo_deleted_at DATETIME NULL,
                contacted_at DATETIME NULL,
                followup_at DATETIME NULL,
                ticket_id $fk NULL,
                blocked TINYINT NOT NULL DEFAULT 0,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                last_activity_at DATETIME NOT NULL
            )",
            "lead_events (
                id $id,
                lead_id $fk NOT NULL,
                user_id $fk NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'note',
                body MEDIUMTEXT,
                created_at DATETIME NOT NULL
            )",
            "lead_blocklist (
                id $id,
                hash VARCHAR(64) NOT NULL UNIQUE,
                created_at DATETIME NOT NULL
            )",
            "demos (
                id $id,
                lead_id $fk NULL,
                slug VARCHAR(60) NOT NULL UNIQUE,
                preset VARCHAR(20) NOT NULL DEFAULT 'handwerk',
                data MEDIUMTEXT,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                deployed_at DATETIME NULL,
                deleted_at DATETIME NULL,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "site_checks (
                id $id,
                project_id $fk NOT NULL,
                checked_at DATETIME NOT NULL,
                ok TINYINT NOT NULL DEFAULT 0,
                status INT NOT NULL DEFAULT 0,
                ms INT NOT NULL DEFAULT 0,
                ssl_days INT NULL,
                form TINYINT NULL,
                error VARCHAR(255) NOT NULL DEFAULT ''
            )",
            "care_reports (
                id $id,
                project_id $fk NOT NULL,
                month CHAR(7) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                stats MEDIUMTEXT,
                done_text MEDIUMTEXT,
                note MEDIUMTEXT,
                sent_at DATETIME NULL,
                sent_to VARCHAR(190) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )",
            "content_requests (
                id $id,
                project_id $fk NOT NULL,
                token VARCHAR(32) NOT NULL UNIQUE,
                intro TEXT,
                created_by $fk NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                closed_at DATETIME NULL,
                customer_at DATETIME NULL,
                seen_at DATETIME NULL
            )",
            "content_items (
                id $id,
                request_id $fk NOT NULL,
                label VARCHAR(150) NOT NULL,
                hint VARCHAR(300) NOT NULL DEFAULT '',
                kind VARCHAR(10) NOT NULL DEFAULT 'both',
                sort INT NOT NULL DEFAULT 0,
                done TINYINT NOT NULL DEFAULT 0,
                text MEDIUMTEXT,
                done_at DATETIME NULL,
                updated_at DATETIME NOT NULL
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
        // Neue Spalten für bereits bestehende Tabellen (CREATE TABLE IF NOT EXISTS ergänzt keine Spalten)
        $columns = [
            ['bookings', 'video_url', "VARCHAR(255) NOT NULL DEFAULT ''"],
            ['projects', 'monitor', 'TINYINT NOT NULL DEFAULT 0'],
            ['leads', 'street', "VARCHAR(150) NOT NULL DEFAULT ''"],
            ['leads', 'zip', "VARCHAR(10) NOT NULL DEFAULT ''"],
            ['leads', 'source', "VARCHAR(190) NOT NULL DEFAULT ''"],
            ['leads', 'channel', "VARCHAR(10) NOT NULL DEFAULT ''"],
            ['projects', 'monitor_alert', "VARCHAR(60) NOT NULL DEFAULT ''"],
            ['projects', 'report_email', "VARCHAR(190) NOT NULL DEFAULT ''"],
        ];
        foreach ($columns as [$table, $col, $def]) {
            try {
                Db::pdo()->query("SELECT $col FROM $table LIMIT 0");
            } catch (PDOException) {
                Db::pdo()->exec("ALTER TABLE $table ADD COLUMN $col $def");
            }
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
            'idx_off_project ON offers (project_id)',
            'idx_inv_project ON invoices (project_id)',
            'idx_inv_state ON invoices (status, due_date)',
            'idx_pay_inv ON invoice_payments (invoice_id)',
            'idx_ilog ON invoice_log (invoice_id)',
            'idx_time_project ON time_entries (project_id, invoice_id)',
            'idx_time_user ON time_entries (user_id, ended_at)',
            'idx_meet_ticket ON meetings (ticket_id)',
            'idx_meet_project ON meetings (project_id)',
            'idx_slot_start ON booking_slots (starts_at, status)',
            'idx_book_ticket ON bookings (ticket_id)',
            'idx_lead_stage ON leads (stage, last_activity_at)',
            'idx_lead_email ON leads (email)',
            'idx_le_lead ON lead_events (lead_id, created_at)',
            'idx_demo_lead ON demos (lead_id)',
            'idx_sc_project ON site_checks (project_id, checked_at)',
            'idx_cr_month ON care_reports (project_id, month)',
            'idx_creq_project ON content_requests (project_id)',
            'idx_citem_req ON content_items (request_id, sort)',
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
