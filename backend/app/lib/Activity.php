<?php
declare(strict_types=1);

/** Protokoll: wer hat wann was geändert (nur für Inhaber sichtbar). */
final class Activity
{
    public static function log(string $action, string $entity = '', ?int $entityId = null, string $details = '', ?int $userId = null): void
    {
        try {
            Db::insert('activity', [
                'user_id'   => $userId ?? (Auth::user()['id'] ?? null),
                'action'    => $action,
                'entity'    => $entity,
                'entity_id' => $entityId,
                'details'   => mb_substr($details, 0, 500),
                'created_at' => now(),
            ]);
        } catch (Throwable $ex) {
            error_log('[Activity] ' . $ex->getMessage());
        }
    }

    public const LABELS = [
        'login' => 'Anmeldung', 'mfa_setup' => '2FA eingerichtet', 'mfa_reset' => '2FA zurückgesetzt',
        'ticket_create' => 'Ticket angelegt', 'ticket_status' => 'Status geändert', 'ticket_assign' => 'Zugewiesen',
        'ticket_reply' => 'Antwort gesendet', 'ticket_note' => 'Notiz', 'ticket_delete' => 'Ticket gelöscht',
        'ticket_anonymize' => 'Ticket anonymisiert', 'project_create' => 'Projekt angelegt', 'project_update' => 'Projekt geändert',
        'customer_update' => 'Kunde geändert', 'customer_delete' => 'Kunde gelöscht', 'user_create' => 'Zugang angelegt',
        'user_update' => 'Zugang geändert', 'password_reset' => 'Passwort zurückgesetzt', 'settings' => 'Einstellungen',
        'file_upload' => 'Datei hochgeladen', 'file_delete' => 'Datei gelöscht', 'mail_promote' => 'Mail zu Ticket gemacht',
        'backup' => 'Backup', 'update' => 'Update', 'website' => 'Website', 'contract' => 'Vertrag', 'offer' => 'Angebot', 'invoice' => 'Rechnung', 'time' => 'Zeiterfassung', 'meeting' => 'Erstgespräch', 'booking' => 'Terminbuchung', 'lead' => 'Akquise', 'demo' => 'Demo', 'care' => 'Betreuung', 'content' => 'Inhalte',
    ];
}
