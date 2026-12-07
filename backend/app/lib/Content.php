<?php
declare(strict_types=1);

/**
 * Inhalte-Sammler: Kunden bekommen pro Projekt einen Link ohne Anmeldung und liefern dort Logo, Fotos und Texte
 * anhand einer Checkliste. Dateien liegen wie alle Dateien in der Datenbank (owner_type „content“ = Checklisten-Punkt).
 */
final class Content
{
    public const DEFAULTS = [
        'logo' => ['Logo', 'Am besten als Vektordatei (SVG, PDF, AI oder EPS) oder als großes PNG mit transparentem Hintergrund.', 'file'],
        'photos' => ['Fotos', 'Bilder von Ihrer Arbeit, dem Team und dem Betrieb – gern direkt vom Handy, in voller Größe.', 'file'],
        'about' => ['Über uns', 'Wer sind Sie, seit wann gibt es den Betrieb, was macht Sie aus? Stichpunkte reichen völlig.', 'text'],
        'services' => ['Leistungen', 'Was bieten Sie an? Was davon möchten Sie besonders hervorheben?', 'text'],
        'hours' => ['Öffnungszeiten', 'Wann sind Sie erreichbar? Gern auch Ausnahmen wie Betriebsferien.', 'text'],
        'imprint' => ['Angaben fürs Impressum', 'Firmenname und Rechtsform, Inhaber oder Geschäftsführer, Anschrift, ggf. Handelsregister, USt-IdNr., Kammer und Berufsbezeichnung.', 'text'],
        'references' => ['Referenzen', 'Fotos von abgeschlossenen Projekten – gern mit Ort und einem Satz dazu.', 'both'],
        'reviews' => ['Kundenstimmen', 'Bewertungen, die wir zeigen dürfen – mit Namen oder Initialen.', 'text'],
    ];
    public const PRESELECTED = ['logo', 'photos', 'about', 'services', 'hours'];
    public const KINDS = ['both' => 'Text und Dateien', 'text' => 'nur Text', 'file' => 'nur Dateien'];
    public const MAX_FILES_PER_ITEM = 40;
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'tif', 'tiff', 'svg', 'ai', 'eps', 'psd', 'pdf',
        'doc', 'docx', 'odt', 'rtf', 'txt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'zip'];

    public static function forProject(int $pid): ?array
    {
        return Db::one('SELECT * FROM content_requests WHERE project_id = ? ORDER BY id DESC LIMIT 1', [$pid]);
    }

    public static function byToken(string $token): ?array
    {
        return Db::one('SELECT * FROM content_requests WHERE token = ?', [$token]);
    }

    public static function requestForItem(int $itemId): ?array
    {
        return Db::one('SELECT r.* FROM content_requests r JOIN content_items i ON i.request_id = r.id WHERE i.id = ?', [$itemId]);
    }

    public static function items(int $rid): array
    {
        return Db::all('SELECT * FROM content_items WHERE request_id = ? ORDER BY sort, id', [$rid]);
    }

    /** Dateien je Punkt: [item_id => [files…]] */
    public static function files(int $rid): array
    {
        $out = [];
        foreach (Db::all("SELECT f.id, f.owner_id, f.name, f.size, f.created_at FROM files f JOIN content_items i ON i.id = f.owner_id
            WHERE f.owner_type = 'content' AND i.request_id = ? ORDER BY f.id", [$rid]) as $f) $out[(int)$f['owner_id']][] = $f;
        return $out;
    }

    public static function url(array $req): string
    {
        return abs_url('inhalte/' . $req['token']);
    }

    public static function create(int $pid, array $keys, string $custom, string $intro, array $u): array
    {
        $id = Db::insert('content_requests', ['project_id' => $pid, 'token' => bin2hex(random_bytes(16)), 'intro' => mb_substr(trim($intro), 0, 2000),
            'created_by' => (int)$u['id'], 'created_at' => now(), 'updated_at' => now()]);
        $sort = 0;
        foreach (self::DEFAULTS as $k => [$label, $hint, $kind]) {
            if (in_array($k, $keys, true)) self::addItem($id, $label, $hint, $kind, $sort++);
        }
        foreach (DemoKit::pairs($custom) as [$label, $hint]) self::addItem($id, $label, $hint, 'both', $sort++);
        Activity::log('content', 'project', $pid, 'Inhalte-Link erstellt');
        Projects::touch($pid);
        return Db::one('SELECT * FROM content_requests WHERE id = ?', [$id]);
    }

    public static function addItem(int $rid, string $label, string $hint, string $kind, ?int $sort = null): int
    {
        $label = mb_substr(trim($label), 0, 150);
        if ($label === '') throw new RuntimeException('Bitte eine Bezeichnung angeben.');
        $sort ??= (int)Db::value('SELECT COALESCE(MAX(sort), 0) + 1 FROM content_items WHERE request_id = ?', [$rid]);
        return Db::insert('content_items', ['request_id' => $rid, 'label' => $label, 'hint' => mb_substr(trim($hint), 0, 300),
            'kind' => isset(self::KINDS[$kind]) ? $kind : 'both', 'sort' => $sort, 'done' => 0, 'text' => '', 'updated_at' => now()]);
    }

    public static function removeItem(int $rid, int $itemId): void
    {
        if (!Db::value('SELECT COUNT(*) FROM content_items WHERE id = ? AND request_id = ?', [$itemId, $rid])) return;
        Db::run("DELETE FROM files WHERE owner_type = 'content' AND owner_id = ?", [$itemId]);
        Db::run('DELETE FROM content_items WHERE id = ?', [$itemId]);
    }

    public static function delete(array $req): void
    {
        foreach (self::items((int)$req['id']) as $i) self::removeItem((int)$req['id'], (int)$i['id']);
        Db::run('DELETE FROM content_requests WHERE id = ?', [$req['id']]);
    }

    /** @return array{done:int, some:int, total:int, percent:int} */
    public static function progress(array $items, array $files): array
    {
        $done = $some = 0;
        foreach ($items as $i) {
            if ($i['done']) $done++;
            elseif (trim((string)$i['text']) !== '' || !empty($files[(int)$i['id']])) $some++;
        }
        $total = count($items);
        return ['done' => $done, 'some' => $some, 'total' => $total, 'percent' => $total ? (int)(round($done / $total * 10) * 10) : 0];
    }

    /** Kunde speichert einen Punkt: Text, Häkchen, neue Dateien. Gibt Fehlertexte zurück. */
    public static function saveItem(array $req, array $item, string $text, bool $done, array $uploads): array
    {
        $errors = [];
        $data = ['updated_at' => now()];
        if ($item['kind'] !== 'file') $data['text'] = mb_substr(str_replace("\r\n", "\n", $text), 0, 20000);
        $count = (int)Db::value("SELECT COUNT(*) FROM files WHERE owner_type = 'content' AND owner_id = ?", [$item['id']]);
        if ($item['kind'] !== 'text') {
            foreach ($uploads as $f) {
                if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                if ($count >= self::MAX_FILES_PER_ITEM) { $errors[] = 'Maximal ' . self::MAX_FILES_PER_ITEM . ' Dateien pro Punkt.'; break; }
                $err = self::storeUpload((int)$item['id'], $f);
                if ($err) $errors[] = $err; else $count++;
            }
        }
        $data['done'] = $done ? 1 : 0;
        if ($done && !$item['done']) $data['done_at'] = now();
        if (!$done) $data['done_at'] = null;
        Db::update('content_items', $data, (int)$item['id']);
        Db::update('content_requests', ['customer_at' => now(), 'updated_at' => now()], (int)$req['id']);
        return $errors;
    }

    public static function storeUpload(int $itemId, array $f): ?string
    {
        $name = MailMime::sanitizeFilename((string)($f['name'] ?? '')) ?: 'datei';
        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK) return "„{$name}“ konnte nicht hochgeladen werden" . (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? ' – die Datei ist zu groß.' : '.');
        if ((int)$f['size'] > Files::MAX_UPLOAD) return "„{$name}“ ist größer als 15 MB.";
        $ext = mb_strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) return "„{$name}“: Dieser Dateityp geht leider nicht. Bilder, PDF, Office-Dateien und ZIP sind möglich.";
        $mime = function_exists('mime_content_type') ? (mime_content_type($f['tmp_name']) ?: 'application/octet-stream') : 'application/octet-stream';
        Files::store('content', $itemId, $name, $mime, (string)file_get_contents($f['tmp_name']));
        return null;
    }

    public static function deleteFile(array $req, int $fileId): bool
    {
        $f = Db::one("SELECT f.id FROM files f JOIN content_items i ON i.id = f.owner_id WHERE f.owner_type = 'content' AND f.id = ? AND i.request_id = ?", [$fileId, $req['id']]);
        if (!$f) return false;
        Db::run('DELETE FROM files WHERE id = ?', [$fileId]);
        Db::update('content_requests', ['customer_at' => now(), 'updated_at' => now()], (int)$req['id']);
        return true;
    }

    /** $_FILES['x'] mit mehreren Dateien in eine Liste umbauen */
    public static function uploadList(?array $f): array
    {
        if (!$f || !is_array($f['name'] ?? null)) return $f ? [$f] : [];
        $out = [];
        foreach (array_keys($f['name']) as $i) {
            $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }

    /** Für die Übersicht: Kunden haben seit deinem letzten Blick etwas geliefert */
    public static function fresh(): array
    {
        return Db::all("SELECT r.*, p.ref, p.title FROM content_requests r JOIN projects p ON p.id = r.project_id
            WHERE r.customer_at IS NOT NULL AND (r.seen_at IS NULL OR r.customer_at > r.seen_at) AND r.closed_at IS NULL ORDER BY r.customer_at DESC");
    }
}
